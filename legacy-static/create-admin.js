import { createInterface } from 'node:readline/promises';
import { stdin, stdout } from 'node:process';
import { createUser, openDatabase } from './db.js';

function promptHidden(prompt) {
  if (!stdin.isTTY || typeof stdin.setRawMode !== 'function') {
    return Promise.reject(new Error('Run this command in an interactive terminal so the password can be entered securely.'));
  }

  return new Promise((resolve, reject) => {
    let value = '';
    stdout.write(prompt);
    stdin.setRawMode(true);
    stdin.resume();
    const restore = () => {
      stdin.setRawMode(false);
      stdin.pause();
      stdin.off('data', onData);
    };
    const onData = (chunk) => {
      for (const character of chunk.toString('utf8')) {
        if (character === '\u0003') {
          restore();
          stdout.write('\n');
          reject(new Error('Cancelled.'));
          return;
        }
        if (character === '\r' || character === '\n') {
          restore();
          stdout.write('\n');
          resolve(value);
          return;
        }
        if (character === '\u007f' || character === '\b') {
          value = value.slice(0, -1);
        } else if (character >= ' ' && character !== '\u007f') {
          value += character;
        }
      }
    };
    stdin.on('data', onData);
  });
}

const db = openDatabase();
const readline = createInterface({ input: stdin, output: stdout });

try {
  const username = (await readline.question('Admin username (3-32 characters): ')).trim();
  if (!/^[A-Za-z0-9_.-]{3,32}$/.test(username)) {
    throw new Error('Username must be 3–32 letters, numbers, dots, underscores, or hyphens.');
  }
  const name = (await readline.question('Admin display name: ')).trim();
  if (!name || name.length > 60) {
    throw new Error('Display name must be 1–60 characters.');
  }
  readline.close();

  const password = await promptHidden('Admin password (minimum 12 characters): ');
  const confirmation = await promptHidden('Confirm password: ');
  if (password.length < 12) {
    throw new Error('Password must be at least 12 characters long.');
  }
  if (password !== confirmation) {
    throw new Error('Passwords do not match.');
  }

  createUser(db, { username, name, password, role: 'admin' });
  console.log(`Admin account "${username}" created. Sign in at /login.html.`);
} catch (error) {
  console.error(error.message);
  process.exitCode = 1;
} finally {
  readline.close();
  db.close();
}
