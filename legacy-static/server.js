import { createHash, randomBytes, timingSafeEqual } from 'node:crypto';
import { createServer } from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { hashPassword, openDatabase, publicUser, verifyPassword } from './db.js';

const projectRoot = path.dirname(fileURLToPath(import.meta.url));
const sessionDuration = 8 * 60 * 60 * 1000;
const mimeTypes = {
  '.css': 'text/css; charset=utf-8',
  '.html': 'text/html; charset=utf-8',
  '.ico': 'image/x-icon',
  '.js': 'text/javascript; charset=utf-8',
  '.json': 'application/json; charset=utf-8',
  '.png': 'image/png',
  '.svg': 'image/svg+xml'
};
const dummySalt = Buffer.alloc(16);
const dummyPasswordHash = Buffer.alloc(64);

function sendJson(response, status, payload, headers = {}) {
  response.writeHead(status, {
    'Cache-Control': 'no-store',
    'Content-Type': 'application/json; charset=utf-8',
    'X-Content-Type-Options': 'nosniff',
    ...headers
  });
  response.end(JSON.stringify(payload));
}

function sessionCookie(token, secure) {
  return `sb_session=${token}; Path=/; HttpOnly; SameSite=Strict; Max-Age=${Math.floor(sessionDuration / 1000)}${secure ? '; Secure' : ''}`;
}

function clearSessionCookie(secure) {
  return `sb_session=; Path=/; HttpOnly; SameSite=Strict; Max-Age=0${secure ? '; Secure' : ''}`;
}

function parseCookies(header = '') {
  return Object.fromEntries(header.split(';').map((part) => {
    const separator = part.indexOf('=');
    return separator < 0
      ? ['', '']
      : [part.slice(0, separator).trim(), part.slice(separator + 1).trim()];
  }).filter(([name]) => name));
}

async function readJson(request) {
  let body = '';
  for await (const chunk of request) {
    body += chunk;
    if (body.length > 16_384) {
      throw Object.assign(new Error('Request body is too large.'), { status: 413 });
    }
  }
  try {
    return JSON.parse(body || '{}');
  } catch {
    throw Object.assign(new Error('Request body must be valid JSON.'), { status: 400 });
  }
}

function validOrigin(request) {
  const origin = request.headers.origin;
  if (!origin) return true;
  const host = request.headers.host;
  return host && origin === `http://${host}`;
}

function sessionUser(db, request) {
  const token = parseCookies(request.headers.cookie).sb_session;
  if (!token || !/^[a-f0-9]{64}$/.test(token)) return null;
  const tokenHash = createHash('sha256').update(token).digest();
  const session = db.prepare(`
    SELECT users.*, sessions.expires_at
    FROM sessions JOIN users ON users.id = sessions.user_id
    WHERE sessions.token_hash = ?
  `).get(tokenHash);
  if (!session) return null;
  if (session.expires_at <= Date.now()) {
    db.prepare('DELETE FROM sessions WHERE token_hash = ?').run(tokenHash);
    return null;
  }
  return session;
}

function sendStatic(response, filePath, headOnly = false, noStore = false) {
  const extension = path.extname(filePath).toLowerCase();
  const contentType = mimeTypes[extension];
  if (!contentType || !fs.existsSync(filePath) || !fs.statSync(filePath).isFile()) {
    sendJson(response, 404, { error: 'Not found.' });
    return;
  }
  response.writeHead(200, {
    'Cache-Control': noStore ? 'no-store' : extension === '.html' ? 'no-cache' : 'public, max-age=300',
    'Content-Type': contentType,
    'X-Content-Type-Options': 'nosniff',
    'Content-Security-Policy': "default-src 'self' https://fonts.googleapis.com https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; script-src 'self' 'unsafe-inline'; connect-src 'self' http://127.0.0.1:11434 http://localhost:11434; object-src 'none'; base-uri 'self'; frame-ancestors 'none'"
  });
  if (headOnly) {
    response.end();
    return;
  }
  fs.createReadStream(filePath).pipe(response);
}

export function createAppServer({
  dbPath,
  root = projectRoot,
  host = '127.0.0.1',
  port = Number(process.env.PORT || 5500)
} = {}) {
  const db = openDatabase(dbPath);
  const attempts = new Map();
  db.prepare('DELETE FROM sessions WHERE expires_at <= ?').run(Date.now());

  const server = createServer(async (request, response) => {
    const secure = Boolean(request.socket.encrypted);
    let pathname;
    try {
      pathname = new URL(request.url, `http://${request.headers.host || '127.0.0.1'}`).pathname;
    } catch {
      sendJson(response, 400, { error: 'Invalid URL.' });
      return;
    }
    try {
      pathname = decodeURIComponent(pathname);
    } catch {
      sendJson(response, 400, { error: 'Invalid path.' });
      return;
    }

    if (pathname.startsWith('/api/')) {
      if (!validOrigin(request)) {
        sendJson(response, 403, { error: 'Cross-origin requests are not allowed.' });
        return;
      }

      if (pathname === '/api/auth/register' && request.method === 'POST') {
        try {
          const body = await readJson(request);
          const username = typeof body.username === 'string' ? body.username.trim() : '';
          const name = typeof body.name === 'string' ? body.name.trim() : '';
          const password = typeof body.password === 'string' ? body.password : '';
          const teach = typeof body.teach === 'string' ? body.teach.trim() : '';
          const want = typeof body.want === 'string' ? body.want.trim() : '';
          if (!/^[A-Za-z0-9_.-]{3,32}$/.test(username)) {
            sendJson(response, 400, { error: 'Username must be 3–32 letters, numbers, dots, underscores, or hyphens.' });
            return;
          }
          if (!name || name.length > 60 || !teach || !want) {
            sendJson(response, 400, { error: 'Enter a display name and choose both skills.' });
            return;
          }
          if (password.length < 12 || password.length > 256) {
            sendJson(response, 400, { error: 'Password must be at least 12 characters long.' });
            return;
          }
          if (db.prepare('SELECT 1 FROM users WHERE username = ?').get(username)) {
            sendJson(response, 409, { error: 'That username is already registered.' });
            return;
          }
          db.exec('BEGIN IMMEDIATE');
          let user;
          let token;
          try {
            const { salt, hash } = hashPassword(password);
            const id = Number(db.prepare(`
              INSERT INTO users (username, name, password_salt, password_hash, role, teach, want)
              VALUES (?, ?, ?, ?, 'student', ?, ?)
            `).run(username, name, salt, hash, teach, want).lastInsertRowid);
            user = db.prepare('SELECT * FROM users WHERE id = ?').get(id);
            token = randomBytes(32).toString('hex');
            db.prepare('INSERT INTO sessions (token_hash, user_id, expires_at) VALUES (?, ?, ?)')
              .run(createHash('sha256').update(token).digest(), id, Date.now() + sessionDuration);
            db.exec('COMMIT');
          } catch (error) {
            db.exec('ROLLBACK');
            throw error;
          }
          sendJson(response, 201, { user: publicUser(user) }, {
            'Set-Cookie': sessionCookie(token, secure)
          });
        } catch (error) {
          if (error.errcode === 2067) {
            sendJson(response, 409, { error: 'That username is already registered.' });
            return;
          }
          sendJson(response, error.status || 400, { error: error.status ? error.message : 'Could not create the account.' });
        }
        return;
      }

      if (pathname === '/api/auth/login' && request.method === 'POST') {
        const address = request.socket.remoteAddress || 'unknown';
        const now = Date.now();
        const rate = attempts.get(address) || { count: 0, resetAt: now + 15 * 60 * 1000 };
        if (rate.resetAt <= now) {
          rate.count = 0;
          rate.resetAt = now + 15 * 60 * 1000;
        }
        if (rate.count >= 10) {
          sendJson(response, 429, { error: 'Too many login attempts. Try again in 15 minutes.' });
          return;
        }
        rate.count += 1;
        attempts.set(address, rate);
        if (attempts.size > 256) {
          for (const [key, value] of attempts) {
            if (value.resetAt <= now) attempts.delete(key);
          }
        }

        try {
          const body = await readJson(request);
          const username = typeof body.username === 'string' ? body.username.trim() : '';
          const password = typeof body.password === 'string' ? body.password : '';
          if (password.length > 256) {
            sendJson(response, 400, { error: 'Password is too long.' });
            return;
          }
          const user = db.prepare('SELECT * FROM users WHERE username = ?').get(username);
          const passwordMatches = verifyPassword(
            password,
            user?.password_salt || dummySalt,
            user?.password_hash || dummyPasswordHash
          );
          if (!user || !passwordMatches) {
            sendJson(response, 401, { error: 'Invalid username or password.' });
            return;
          }

          attempts.delete(address);
          const token = randomBytes(32).toString('hex');
          db.prepare('INSERT INTO sessions (token_hash, user_id, expires_at) VALUES (?, ?, ?)')
            .run(createHash('sha256').update(token).digest(), user.id, now + sessionDuration);
          sendJson(response, 200, { user: publicUser(user) }, {
            'Set-Cookie': sessionCookie(token, secure)
          });
        } catch (error) {
          sendJson(response, error.status || 400, { error: error.status ? error.message : 'Could not sign in.' });
        }
        return;
      }

      if (pathname === '/api/auth/me' && request.method === 'GET') {
        const user = sessionUser(db, request);
        sendJson(response, 200, { user: user ? publicUser(user) : null });
        return;
      }

      if (pathname === '/api/auth/logout' && request.method === 'POST') {
        const token = parseCookies(request.headers.cookie).sb_session;
        if (token && /^[a-f0-9]{64}$/.test(token)) {
          db.prepare('DELETE FROM sessions WHERE token_hash = ?')
            .run(createHash('sha256').update(token).digest());
        }
        sendJson(response, 200, { ok: true }, { 'Set-Cookie': clearSessionCookie(secure) });
        return;
      }

      if (pathname === '/api/admin/overview' && request.method === 'GET') {
        const user = sessionUser(db, request);
        if (!user) {
          sendJson(response, 401, { error: 'Sign in to continue.' });
          return;
        }
        if (user.role !== 'admin') {
          sendJson(response, 403, { error: 'Administrator access required.' });
          return;
        }
        const users = db.prepare(`
          SELECT id, username, name, role, teach, want, created_at
          FROM users ORDER BY created_at DESC, id DESC
        `).all();
        sendJson(response, 200, {
          users,
          counts: {
            total: users.length,
            admins: users.filter((profile) => profile.role === 'admin').length,
            students: users.filter((profile) => profile.role === 'student').length
          }
        });
        return;
      }

      sendJson(response, 404, { error: 'Not found.' });
      return;
    }

    if (request.method !== 'GET' && request.method !== 'HEAD') {
      sendJson(response, 405, { error: 'Method not allowed.' });
      return;
    }

    if (['/admin-dashboard.html', '/admin-dashboard'].includes(pathname.toLowerCase())) {
      const user = sessionUser(db, request);
      if (!user) {
        response.writeHead(303, { Location: '/login.html?admin=required', 'Cache-Control': 'no-store' });
        response.end();
        return;
      }
      if (user.role !== 'admin') {
        response.writeHead(303, { Location: '/dashboard.html', 'Cache-Control': 'no-store' });
        response.end();
        return;
      }
      sendStatic(response, path.join(root, 'admin-dashboard.html'), request.method === 'HEAD', true);
      return;
    }

    let relativePath = pathname.replace(/^\/+/, '');
    if (!relativePath) relativePath = 'index.html';
    const foldedPath = relativePath.toLowerCase();
    if (['server.js', 'db.js', 'create-admin.js', 'package.json', 'package-lock.json'].includes(foldedPath) ||
      foldedPath.startsWith('data/') || foldedPath.startsWith('tests/')) {
      sendJson(response, 404, { error: 'Not found.' });
      return;
    }
    const filePath = path.resolve(root, relativePath);
    if (filePath !== root && !filePath.startsWith(root + path.sep)) {
      sendJson(response, 404, { error: 'Not found.' });
      return;
    }
    sendStatic(response, filePath, request.method === 'HEAD');
  });

  server.once('close', () => db.close());
  server.listen(port, host);
  return { server, db, attempts };
}

if (process.argv[1] && path.resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  const { server } = createAppServer();
  server.on('listening', () => {
    const address = server.address();
    console.log(`SkillBridge is listening at http://${address.address}:${address.port}`);
  });
}
