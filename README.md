# CrewLink

An event volunteer management app. Organizers create events and roles, volunteers apply, organizers accept or reject applications, and attendance is tracked with check-in/check-out and no-show handling.

Built with plain PHP 8 + MySQL (no framework), Bootstrap 5 from CDN, and vanilla JavaScript (Fetch). Runs locally with the PHP built-in server.

---
## Live Link

https://crewlink-web.freedev.app/ 

## Features

**Everyone**
- Sign up, log in, log out — passwords hashed with `password_hash()`, sessions regenerated on login
- Client-side form checks plus server-side validation on every form
- Profile page to edit name and email
- Change password (requires current password)
- Custom 404 and 403 pages
- CSRF protection on every POST form and every Fetch call

**Volunteers**
- Search events by title and filter by date or location, with pagination
- View roles on an event with shift times and open slots
- Apply to a role (blocked if full, if the event is closed, if it overlaps an accepted shift, or if the volunteer has 3+ no-shows)
- Cancel a pending application; re-apply after cancelling or being rejected
- See application status on a My Applications page
- Check in and out of accepted shifts during the shift window
- Read crew announcements and role-targeted announcements they are accepted for

**Organizers**
- Create, edit and delete events they own
- Add, edit and delete roles (slots cannot be lowered below the number already accepted)
- Accept or reject applicants without a page reload (Fetch, spinner, live row update)
- Track attendance per event — present, absent, no-show, not yet in
- Mark no-shows after shifts end (idempotent — one per application)
- Export an event's attendance as CSV
- Post announcements to the whole crew or one role; pin, edit, delete them

**Admins**
- Dashboard with totals (users, events), role fill rate, attendance rate and no-show rate
- User management — change any user's role, delete users (with last-admin and self protection)
- Admin can act on any event (edit, delete, attendance, announcements)

**Advanced**
- Capacity cap enforced transactionally: accepting the last slot from two organizer tabs cannot over-fill a role (`SELECT ... FOR UPDATE` on the role row)
- Overlap rule checked both at apply time and again at accept time
- No-show marking exactly once per application via the `UNIQUE(application_id)` on `checkins`
- Login attempt limit — 5 failed attempts locks an email for 15 minutes
- Friendly error handling — no stack traces reach the browser; real errors are logged
- Rate-limited smart application assistant (Groq) — PHP computes eligibility, the model only ranks from that set; hallucinated role IDs are dropped
- Standalone local MCP server (JSON-RPC 2.0 over stdio) exposing database queries for events, roles, and stats to MCP clients (like Claude Desktop)

---

## Requirements

- PHP 8.0 or newer (8.3+ recommended)
- MySQL 8.0+ (or MariaDB 10.5+)
- A local web server — either:
  - PHP's built-in server: `php -S localhost:8000`
  - Apache with `mod_rewrite` (Laragon, WAMP, XAMPP)
- MySQL Workbench (or any MySQL client) to import the schema
- Git
- Node.js (optional, only if you want to run the MCP Inspector)

No Composer is required for the core app.

---
## Screenshots

## Setup

### 1. Get the code

```bash
git clone <your-repo-url> crewlink
cd crewlink
```


### 2. Create the database and import the schema

Open MySQL Workbench, connect to your local server, and run:

```sql
CREATE DATABASE crewlink CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then import the schema and seed:

```bash
mysql -u root -p crewlink < sql/schema.sql
mysql -u root -p crewlink < sql/seed.sql
```

Or in Workbench: **Server → Data Import → Import from Self-Contained File**, select `sql/schema.sql`, set the **Default Target Schema** to `crewlink`, and start the import. Repeat for `sql/seed.sql`.

Verify:

```bash
mysql -u root -p crewlink -e "SHOW TABLES;"
```

You should see: `ai_requests`, `announcements`, `applications`, `checkins`, `events`, `login_attempts`, `roles`, `users`.

### 3. Configure the database connection

Copy the template and fill in your credentials:

```bash
cp config/database.example.php config/database.php
```

Edit `config/database.php`:

```php
<?php

return [
    'host'     => '127.0.0.1',
    'port'     => '3306',
    'dbname'   => 'crewlink',
    'username' => 'root',
    'password' => 'your_mysql_password',
    'charset'  => 'utf8mb4',
];
```

> `config/database.php` is gitignored — it will not be committed.

### 4. (Optional) Configure the assistant

The smart application assistant calls a model API. Without a key, the assistant shows a friendly `"not configured"` message; the rest of the app works normally.

```bash
cp config/ai.example.php config/ai.php
```

Put your API key in `config/ai.php`. Groq's free tier (`[https://api.groq.com/openai/v1/chat/completions](https://api.groq.com/openai/v1/chat/completions)`, model `openai/gpt-oss-20b`) is what this project was built against; any OpenAI-compatible endpoint works by changing `endpoint` and `model`.

> `config/ai.php` is gitignored.

### 5. Start the web server

From the project root:

```bash
php -S localhost:8000
```

Open `http://localhost:8000` in a browser.

### 6. Log in with a demo account

The seed creates five accounts:

| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@crewlink.test` | `admin123` |
| **Organizer** | `organizer@crewlink.test` | `organizer123` |
| **Volunteer** | `volunteer1@crewlink.test` | `volunteer123` |
| **Volunteer** | `volunteer2@crewlink.test` | `volunteer123` |
| **Volunteer** | `volunteer3@crewlink.test` | `volunteer123` |

> **Note:** `volunteer3` has `no_show_count = 3` in the seed, so the `"blocked from applying"` banner is visible out of the box. Change these passwords before using this on a public server.

---

## Folder Map

```text
crewlink/
├── index.php                  # Front controller + error handler + route whitelist
├── 404.php, 403.php, 500.php  # Friendly error pages
├── config/
│   ├── database.example.php   # Committed template
│   ├── database.php           # Real credentials (gitignored)
│   ├── ai.example.php         # Assistant config template
│   └── ai.php                 # Assistant config (gitignored)
├── includes/
│   ├── helpers.php            # e(), flash, redirect, pagination, CSRF, guards
│   ├── header.php             # HTML head, navbar, flash rendering
│   └── footer.php
├── src/
│   ├── Database.php           # PDO wrapper with exceptions and utf8mb4
│   ├── User.php               # Signup, lookup, role management
│   ├── Event.php              # Event CRUD + list with filters and pagination
│   ├── Role.php               # Role CRUD + accepted count
│   ├── Application.php        # Apply, decide (transactional accept), list
│   ├── Checkin.php            # Check in/out, attendance, mark no-shows
│   ├── Announcement.php       # Post, visibility filter, pin, edit, delete
│   ├── Stats.php              # Dashboard totals
│   └── Assistant.php          # Eligibility rules for the AI assistant
├── pages/                     # One file per page (signup, login, events, ...)
├── api/                       # JSON endpoints (decide, checkin, announcement, ...)
├── mcp/
│   └── server.php             # Standalone STDIO MCP server for local tools
├── assets/
│   ├── css/
│   └── js/                    # applicants.js, checkin.js, announcements.js, etc.
├── sql/
│   ├── schema.sql             # All CREATE TABLE statements
│   └── seed.sql               # Demo data
├── .mcp.json                  # Configuration for local MCP clients
└── docs/                      # ER diagram, proposal, technical doc, walkthrough
```

---

## Business Rules Enforced in the Code

- **One application per volunteer per role** — `UNIQUE (role_id, volunteer_id)` on `applications`.
- **Capacity cap on accept** — `Application::decide()` opens a transaction, locks the role row with `SELECT ... FOR UPDATE`, counts accepted inside the lock, then updates. Two tabs cannot accept the last slot.
- **Overlap on apply** — `Application::apply()` rejects a role that overlaps any accepted shift (`start < new_end AND end > new_start`). Pending shifts do not block.
- **Overlap re-check on accept** — The same rule is enforced again inside the transaction at accept time.
- **No-show limit** — `apply()` blocks when `users.no_show_count >= 3`.
- **Check-in window** — `Checkin::checkIn()` only allows actions while `NOW()` is between `shift_start` and `shift_end`. The UI mirrors this.
- **No-show marking exactly once** — Relies on the `UNIQUE(application_id)` on `checkins`.
- **Shift end after start** — Enforced in role forms.
- **Slots cannot drop below accepted** — `Role::acceptedCount()` is checked in `role_edit.php`.
- **Announcement visibility in SQL** — Role-targeted announcements are filtered via SQL subqueries based on accepted applications.
- **Re-apply allowed after cancel/reject** — The existing `(role_id, volunteer_id)` row is reset to `pending`.
- **Last-admin protection** — An admin cannot demote/delete themselves or the last remaining admin.
- **Login attempt limit** — 5 failures in 15 minutes locks the email for 15 minutes.
- **CSRF** — Every `POST` form and `fetch` call sends a per-session token.

---

## The AI Assistant

Available at `/?page=assistant` (volunteer-only). The volunteer describes their availability and skills in natural language.

1. The endpoint runs `Assistant::eligibleRoles()` in PHP first to filter roles.
2. The model (via Groq) only ranks from that candidate list.
3. Hallucinated role IDs are discarded.
4. **Rate limit:** 10 requests per user per hour.

---

## Local MCP Server

The project includes a standalone MCP (Model Context Protocol) server in `mcp/server.php`. It allows AI clients (like Claude Desktop or the MCP Inspector) to interact directly with your local database via `stdio` (Standard Input/Output), without needing the web server.

It exposes three tools:

- `list_events` — Search upcoming events.
- `get_event` — Get details and roles for a specific event.
- `get_stats` — Get platform totals.

### How to test it with MCP Inspector

You can test the server locally without Claude Desktop using the MCP Inspector. Run this from the project root:

```bash
npx @modelcontextprotocol/inspector php mcp/server.php
```

This will open a browser UI where you can connect to the local server, list the tools, and execute them against your MySQL database.

### How to use it with Claude Desktop

The project includes an `.mcp.json` file. To add this server to Claude Desktop:

1. Open your Claude Desktop configuration file (e.g., `%APPDATA%\Claude\claude_desktop_config.json`).
2. Add the absolute path to your `server.php` under the `mcpServers` key:

```json
{
  "mcpServers": {
    "crewlink": {
      "command": "php",
      "args": ["D:\\crewlink\\mcp\\server.php"]
    }
  }
}
```

3. Restart Claude Desktop. You can now ask Claude things like `"What events are coming up in the database?"` and it will use your CrewLink tools to answer.

---

## Development Notes

- **Timezone:** `date_default_timezone_set('Asia/Dhaka')` is set in `includes/helpers.php` so PHP and MySQL agree on `"now"`.
- **Routing:** Every page is `/?page=<name>`; the whitelist lives in `index.php`.
- **Error handling:** `index.php` installs a global exception handler. Real errors go to `error_log`; users see `500.php`.
- **Assets:** Bootstrap 5 via CDN, no build step.
- **Tests / throwaway scripts:** Files matching `_test_*.php` are gitignored.
