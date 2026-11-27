import { DatabaseSync } from 'node:sqlite';
import { randomBytes, scryptSync, timingSafeEqual } from 'node:crypto';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import fs from 'node:fs';

const projectRoot = path.dirname(fileURLToPath(import.meta.url));
const passwordBytes = 64;

export function openDatabase(databasePath = process.env.SKILLBRIDGE_DB || path.join(projectRoot, 'data', 'skillbridge.sqlite')) {
  fs.mkdirSync(path.dirname(databasePath), { recursive: true });
  const db = new DatabaseSync(databasePath);
  db.exec(`
    PRAGMA foreign_keys = ON;
    PRAGMA journal_mode = WAL;
    CREATE TABLE IF NOT EXISTS users (
      id INTEGER PRIMARY KEY,
      username TEXT NOT NULL UNIQUE COLLATE NOCASE,
      name TEXT NOT NULL,
      password_salt BLOB NOT NULL,
      password_hash BLOB NOT NULL,
      role TEXT NOT NULL CHECK (role IN ('admin', 'student')),
      teach TEXT NOT NULL DEFAULT '',
      want TEXT NOT NULL DEFAULT '',
      created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE IF NOT EXISTS sessions (
      token_hash BLOB PRIMARY KEY,
      user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
      expires_at INTEGER NOT NULL
    );
    CREATE INDEX IF NOT EXISTS sessions_expiry ON sessions(expires_at);
  `);
  return db;
}

export function hashPassword(password, salt = randomBytes(16)) {
  return {
    salt,
    hash: scryptSync(password, salt, passwordBytes)
  };
}

export function verifyPassword(password, salt, expectedHash) {
  const actualHash = scryptSync(password, salt, passwordBytes);
  return actualHash.length === expectedHash.length && timingSafeEqual(actualHash, expectedHash);
}

export function createUser(db, { username, name, password, role, teach = '', want = '' }) {
  const { salt, hash } = hashPassword(password);
  const result = db.prepare(`
    INSERT INTO users (username, name, password_salt, password_hash, role, teach, want)
    VALUES (?, ?, ?, ?, ?, ?, ?)
  `).run(username, name, salt, hash, role, teach, want);
  return Number(result.lastInsertRowid);
}

export function publicUser(user) {
  return {
    id: user.id,
    e: String(user.id),
    username: user.username,
    name: user.name,
    role: user.role,
    teach: user.teach,
    want: user.want
  };
}
