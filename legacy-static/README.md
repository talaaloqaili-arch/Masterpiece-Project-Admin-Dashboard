# SkillBridge

SkillBridge is a responsive student skill-exchange application built with
HTML, CSS, vanilla JavaScript, a local Node.js server, SQLite, and Ollama
running on the same computer. It does not use a hosted AI provider.

Requires Node.js 22.13 or later with the built-in `node:sqlite` module.

## Architecture

- HTML files provide the shared page shell, navigation, and page identifier.
- `style.css` contains the responsive design system and shared components.
- `app.js` renders the home, skill discovery, student and admin dashboards,
  and wires up page interactions.
- `server.js` serves the site, handles student registration and sign-in, and
  enforces server-side administrator sessions and permissions.
- `db.js` stores account records and hashed passwords in SQLite.
- `create-admin.js` securely prompts for an administrator account in a local
  terminal. Public registration always creates Student accounts.
- `api.js` loads the bundled illustrative catalog from `data.json`, with
  fallback data if the JSON file is unavailable.
- `ollamaService.js` is the only file that calls Ollama. It provides chat,
  recommendations, roadmaps, skill matching, model settings, and connection
  errors for the AI Assistant page.
- Accounts are stored in the local SQLite database and passwords are hashed
  with Node.js `scrypt`. Shared skills and exchange requests remain local demo
  data in the browser.
- The Admin dashboard page and its data API require an authenticated Admin
  session. Public registration cannot grant the Admin role. This local demo is
  not hardened for public internet deployment.

## Install Ollama and Gemma

1. Install Ollama for your operating system from [ollama.com/download](https://ollama.com/download).
2. Open PowerShell or a terminal and download the default model:

   ```powershell
   ollama pull gemma:latest
   ```

3. Check that Ollama is running and the model is installed:

   ```powershell
   ollama list
   ```

4. Check the local API:

   ```powershell
   Invoke-RestMethod http://127.0.0.1:11434/api/tags
   ```

   The response should include `gemma:latest`.

## Run SkillBridge locally

Create the initial administrator account in an interactive terminal. The
password is entered without being echoed and must be at least 12 characters:

```powershell
npm run create-admin
```

Start the application server:

```powershell
npm start
```

Open <http://127.0.0.1:5500/> in your browser. The server binds to loopback
only. Student accounts can be registered from **Sign Up**; the Admin role is
available only to accounts created with the local setup command. Do not open
the HTML files directly with `file://` or use a separate static server, since
that bypasses the server-side access checks.

The SQLite database is created at `data/skillbridge.sqlite`. To use another
location, set `SKILLBRIDGE_DB` to an absolute path before running either
command. Keep the database file private and backed up.

## Configure the model

Open **AI Assistant**, enter an installed model name in the Ollama model field,
and select **Save model**. The preference is stored in local browser storage.
For example, if you have installed another model, enter its exact name as
shown by `ollama list`. The default is `gemma:latest`.

## Local CORS setup

The browser page and Ollama use different local ports, so Ollama must allow the
exact local web origin. If the browser reports a CORS error:

1. Close the Ollama desktop application or stop the existing Ollama server.
2. In a PowerShell window, set origins for the local server and start Ollama
   in that same window:

   ```powershell
   $env:OLLAMA_ORIGINS = "http://127.0.0.1:5500,http://localhost:5500"
   ollama serve
   ```

3. Keep that terminal open, reload SkillBridge, then choose **Test connection**.

Only allow the specific loopback origins used for local development. Do not
use `*`, do not add public website origins, and do not expose port `11434` to
the internet. If Ollama was launched by a desktop app or service, configure
the environment variable before starting that process.

## Test the AI features

1. Make sure the SkillBridge server, Ollama, and the configured model are running.
2. Visit **AI Assistant** and select **Test connection**.
3. In **Chat**, ask an educational question. The conversation should show a
   loading message, then the local model's response; blank questions are not
   submitted.
4. In **Recommendations**, enter skills you can teach, a skill you want to
   learn, and an interest. Recommendations can only refer to the bundled
   illustrative demo profiles; they are not real student matches.
5. In **Learning roadmap**, enter a skill, current level, and a duration from
   1 to 52 weeks.
6. In **Skill match**, enter each student's teach/learn skills and request an
   evaluation and exchange plan.
7. Stop Ollama and try an AI action to check the offline message. Reinstall a
   missing model with `ollama pull gemma:latest`.

The project files can be checked without Ollama using:

```powershell
node --check .\app.js
node --check .\api.js
node --check .\ollamaService.js
npm test
```

## Demo and privacy limitations

Student and Admin accounts use server-backed authentication, but shared skill
listings and exchange requests remain browser-local demonstration data and are
not synced between devices. Keep the SQLite database private. The app is
configured for local development, not public deployment; do not expose the
server or Ollama port to the internet. AI requests are sent only to the
configured local Ollama endpoint; recommendation prompts use the bundled demo
roster rather than private account profiles.
