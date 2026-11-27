import assert from 'node:assert/strict';
import { mkdtemp, rm } from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';
import { once } from 'node:events';
import test from 'node:test';
import { createUser } from '../db.js';
import { createAppServer } from '../server.js';

test('only a database-backed administrator can open the admin dashboard', async () => {
  const directory = await mkdtemp(path.join(os.tmpdir(), 'skillbridge-auth-'));
  const app = createAppServer({
    dbPath: path.join(directory, 'test.sqlite'),
    host: '127.0.0.1',
    port: 0
  });
  await once(app.server, 'listening');
  const address = app.server.address();
  const baseUrl = `http://127.0.0.1:${address.port}`;

  try {
    createUser(app.db, {
      username: 'secure-admin',
      name: 'Site Admin',
      password: 'test-admin-password-123',
      role: 'admin'
    });

    const deniedPage = await fetch(`${baseUrl}/admin-dashboard.html`, { redirect: 'manual' });
    assert.equal(deniedPage.status, 303);
    assert.equal(deniedPage.headers.get('location'), '/login.html?admin=required');
    const encodedDeniedPage = await fetch(`${baseUrl}/admin-dashboard%2ehtml`, { redirect: 'manual' });
    assert.equal(encodedDeniedPage.status, 303);
    const caseInsensitiveDeniedPage = await fetch(`${baseUrl}/ADMIN-DASHBOARD.HTML`, { redirect: 'manual' });
    assert.equal(caseInsensitiveDeniedPage.status, 303);

    const deniedApi = await fetch(`${baseUrl}/api/admin/overview`);
    assert.equal(deniedApi.status, 401);
    const anonymousSession = await fetch(`${baseUrl}/api/auth/me`);
    assert.equal(anonymousSession.status, 200);
    assert.deepEqual(await anonymousSession.json(), { user: null });

    const crossOriginRegistration = await fetch(`${baseUrl}/api/auth/register`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Origin: 'http://attacker.example' },
      body: JSON.stringify({})
    });
    assert.equal(crossOriginRegistration.status, 403);

    const registration = await fetch(`${baseUrl}/api/auth/register`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Origin: baseUrl },
      body: JSON.stringify({
        username: 'regular-student',
        name: 'Student',
        password: 'student-password-123',
        teach: 'Programming',
        want: 'Design',
        role: 'admin'
      })
    });
    assert.equal(registration.status, 201);
    const registrationBody = await registration.json();
    assert.equal(registrationBody.user.role, 'student');
    assert.equal(Object.hasOwn(registrationBody.user, 'password_hash'), false);
    const setCookie = registration.headers.get('set-cookie');
    assert.match(setCookie, /HttpOnly/);
    assert.match(setCookie, /SameSite=Strict/);
    const studentCookie = setCookie.split(';')[0];

    const duplicateRegistration = await fetch(`${baseUrl}/api/auth/register`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Origin: baseUrl },
      body: JSON.stringify({
        username: 'REGULAR-STUDENT',
        name: 'Duplicate',
        password: 'another-password-123',
        teach: 'Programming',
        want: 'Design'
      })
    });
    assert.equal(duplicateRegistration.status, 409);

    const studentOverview = await fetch(`${baseUrl}/api/admin/overview`, {
      headers: { Cookie: studentCookie }
    });
    assert.equal(studentOverview.status, 403);

    const studentPage = await fetch(`${baseUrl}/admin-dashboard.html`, {
      headers: { Cookie: studentCookie },
      redirect: 'manual'
    });
    assert.equal(studentPage.status, 303);
    assert.equal(studentPage.headers.get('location'), '/dashboard.html');

    const adminLogin = await fetch(`${baseUrl}/api/auth/login`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Origin: baseUrl },
      body: JSON.stringify({
        username: 'secure-admin',
        password: 'test-admin-password-123'
      })
    });
    assert.equal(adminLogin.status, 200);
    const adminCookie = adminLogin.headers.get('set-cookie').split(';')[0];

    const adminPage = await fetch(`${baseUrl}/admin-dashboard.html`, {
      headers: { Cookie: adminCookie },
      redirect: 'manual'
    });
    assert.equal(adminPage.status, 200);

    const overviewResponse = await fetch(`${baseUrl}/api/admin/overview`, {
      headers: { Cookie: adminCookie }
    });
    assert.equal(overviewResponse.status, 200);
    const overview = await overviewResponse.json();
    assert.deepEqual(overview.counts, { total: 2, admins: 1, students: 1 });

    const logout = await fetch(`${baseUrl}/api/auth/logout`, {
      method: 'POST',
      headers: { Origin: baseUrl, Cookie: adminCookie }
    });
    assert.equal(logout.status, 200);
    const revokedPage = await fetch(`${baseUrl}/admin-dashboard.html`, {
      headers: { Cookie: adminCookie },
      redirect: 'manual'
    });
    assert.equal(revokedPage.status, 303);

    const blockedSource = await fetch(`${baseUrl}/server.js`);
    assert.equal(blockedSource.status, 404);
    const encodedSource = await fetch(`${baseUrl}/%73erver.js`);
    assert.equal(encodedSource.status, 404);
  } finally {
    app.server.close();
    await once(app.server, 'close');
    await rm(directory, { recursive: true, force: true });
  }
});
