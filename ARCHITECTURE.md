# CrewLink Architecture Overview


## 1. High-Level Architecture

```mermaid
flowchart TB
    U[User: Admin / Organizer / Volunteer]

    subgraph Frontend["Presentation Layer"]
        UI[HTML + Bootstrap + CSS]
        JS[JavaScript]
        FETCH[Fetch API]
    end

    subgraph Backend["Application Layer - PHP OOP"]
        ROUTE[Front Controller: index.php]
        AUTH[Auth Guards: requireRole]
        CTRL[Page Controllers]
        API[JSON API Controllers]
        MODEL[Models / Services]
        MCP[CLI MCP Server]
    end

    subgraph Data["Data Layer"]
        PDO[PDO Database Class]
        DB[(MySQL Database)]
    end

    U --> UI
    UI --> JS
    JS --> FETCH
    UI --> ROUTE
    FETCH --> API
    ROUTE --> AUTH
    AUTH --> CTRL
    API --> CTRL
    CTRL --> MODEL
    MODEL --> PDO
    PDO --> DB
    MCP --> MODEL
```

---

## 2. Architecture Layers

### 2.1 Presentation Layer

**Technologies:** HTML, CSS (Bootstrap 5), Vanilla JS.

**Responsibilities:**

- Render the UI and forms.
- Handle client-side validation.
- Show loading indicators (spinners) during Fetch requests.
- Display flash messages for success/error states.

### 2.2 Application Layer

The backend uses OOP and is divided into:

- **Controllers (`pages/`)**: Handle incoming HTTP requests, enforce authentication (`requireRole`), validate input, and render views.
- **API Endpoints (`api/`)**: Handle asynchronous Fetch requests. They strictly return JSON, enforce CSRF protection, and check permissions.
- **Models / Services (`src/`)**: Contain the core business logic and SQL queries. Examples: `Application.php`, `Checkin.php`, `Assistant.php`.
- **Helpers (`includes/`)**: Reusable functions for CSRF, flash messages, layout rendering, and pagination.

### 2.3 Data Layer

- **Database Connection:** Managed by `src/Database.php` using PDO with `ERRMODE_EXCEPTION` and disabled emulation (`EMULATE_PREPARES => false`).
- **Transactions:** Used for critical operations. For example, accepting an application requires locking the role row with `SELECT ... FOR UPDATE` to prevent overfilling.
- **Constraints:** `UNIQUE` constraints (e.g., one application per volunteer per role) enforce data integrity at the database level.

---

## 3. Proposed Project Directory Structure

```text
crewlink/
├── index.php              # Front Controller & Router
├── 404.php, 403.php, 500.php
├── config/                # Database & API configs (gitignored)
├── includes/              # Helpers, Header, Footer
├── src/                   # Core Models (User, Event, Application, Checkin, Assistant)
├── pages/                 # Page Controllers (views)
├── api/                   # JSON Endpoints (checkin, decide, assistant, mcp)
├── mcp/                   # Standalone STDIO MCP server
├── assets/                # CSS, JS, Images
├── sql/                   # schema.sql, seed.sql
├── docs/                  # ER Diagram, Design Docs
├── cli/                   # Command-line scripts (e.g., make_admin.php)
├── .env.example           # Environment variables template
├── AI_LOG.md              # Record of AI usage
└── README.md
```

---

## 4. Main Application Modules

| Module | Responsibilities |
|---|---|
| **Authentication** | Signup, Login, Logout, Password reset. |
| **Profile** | Update name/email, Change password. |
| **Event Management** | Create, edit, and delete events (Organizer only). |
| **Role Management** | Add shifts and slots to events (Organizer only). |
| **Applications** | Apply to roles, cancel applications, accept/reject. |
| **Attendance** | Check-in/out via Fetch, mark no-shows, export CSV. |
| **Announcements** | Post crew-wide or role-specific updates. |
| **Admin** | Dashboard stats, user management (role changes, deletion). |
| **AI Assistant** | Rank open roles based on natural language input. |
| **MCP Server** | Expose Event, Role, and Stats models via stdio to AI clients. |

---

## 5. User Roles and Access Control

CrewLink enforces strict **role-based access control (RBAC)**.

### Admin

- View platform stats on the Admin Dashboard.
- Manage all users (change roles, delete).
- Can act on any event (edit, delete, attendance).

### Organizer

- Create and manage their own events.
- Add, edit, and delete roles for their events.
- Review applicants and accept/reject them.
- Mark no-shows and export attendance CSV.
- Post announcements.

### Volunteer

- Browse upcoming events.
- Apply to open roles (blocked if overlapping or 3+ no-shows).
- Check in/out of accepted shifts.
- Read announcements meant for them.

> **Authorization Rule:** Every protected backend request verifies the session (`requireLogin`) and the role (`requireRole`). For organizer actions, the code explicitly compares the event's `organizer_id` to `$_SESSION['user_id']`. Hiding a button in the UI is not sufficient; the server always checks permissions.

---

## 6. Important System Workflows

### 6.1 Authentication Workflow

```mermaid
flowchart TD
    A[User opens login page]
    B[Enters email and password]
    C[PHP validates CSRF & input]
    D[Find user in database]
    E{Password verified?}
    F[Regenerate session ID]
    G[Redirect to dashboard]
    H[Show login error]

    A --> B --> C --> D --> E
    E -->|Yes| F --> G
    E -->|No| H
```

### 6.2 Accepting an Application (Concurrency Safe)

To prevent two organizers from both accepting the last slot for a role, CrewLink uses a database transaction with a row lock.

```mermaid
sequenceDiagram
    participant Org as Organizer
    participant API as PHP API
    participant DB as MySQL

    Org->>API: POST /api/application_decide.php
    API->>API: Check Session & CSRF
    API->>DB: BEGIN TRANSACTION
    API->>DB: SELECT * FROM roles WHERE id = ? FOR UPDATE
    DB-->>API: Locks role row
    API->>DB: SELECT COUNT(*) FROM applications WHERE status = 'accepted'
    alt Slots >= capacity
        API->>DB: ROLLBACK
        API-->>Org: 409 Conflict "Role is full"
    else Slots < capacity
        API->>DB: UPDATE applications SET status = 'accepted'
        API->>DB: COMMIT
        API-->>Org: 200 OK "Accepted"
    end
```

### 6.3 Fetch API Workflow

Used for checking in, accepting, and posting announcements without a page reload.

1. The JS sends a `POST` request with a JSON body.
2. The request includes a header: `X-CSRF-Token`.
3. The server returns HTTP status codes (`200 OK`, `403 Forbidden`, `409 Conflict`).
4. The JS updates the DOM based on the response.

---

## 7. Database Architecture

The database uses **InnoDB** with foreign key constraints to ensure referential integrity.

**Main Tables:**

| Table | Purpose |
|---|---|
| `users` | Admins, Organizers, Volunteers |
| `events` | Owned by Organizers |
| `roles` | Belongs to an Event, has shift times and slots |
| `applications` | Links a Volunteer to a Role |
| `checkins` | Attendance records for accepted applications |
| `announcements` | Event updates |
| `ai_requests` | Rate limiting for the AI assistant |
| `login_attempts` | Rate limiting for login |

---

## 8. MCP Architecture — Standalone Tools

CrewLink includes an optional, standalone **Model Context Protocol (MCP)** server (`mcp/server.php`). It allows local AI clients (like Claude Desktop) to query CrewLink data via CLI (stdio).

- **Transport:** Standard Input/Output (stdio).
- **Authentication:** Uses a personal token hashed in the database (or environment variable).
- **Tools Exposed:** `list_events`, `get_event`, `get_stats`.
- **Security:** The MCP server bypasses the HTTP layer but still uses the same underlying Models, meaning it respects the same data rules.

---

## 9. Security Architecture

| Security Measure | Implementation |
|---|---|
| **Password Security** | `password_hash()` (bcrypt) and `password_verify()`. |
| **SQL Injection** | PDO prepared statements (no string concatenation). |
| **Authentication** | PHP Sessions. |
| **Authorization** | `requireRole()` guards and ownership checks (`organizer_id === user_id`). |
| **CSRF Protection** | Token generated in session, verified on all POST requests (Forms and Fetch). |
| **XSS Prevention** | `htmlspecialchars()` used via a global `e()` helper. |
| **Error Handling** | Friendly error pages (403, 404, 500). Stack traces are logged, never shown to users. |
| **Rate Limiting** | Max 5 login attempts / 15 mins. Max 10 AI requests / hour. |

---

## 10. Development and Deployment

- **Local:** PHP Built-in Server (`php -S localhost:8000`).
- **Production:** Can be deployed to Render, Railway, or Apache (XAMPP).
- **Database:** MySQL (managed via Workbench or phpMyAdmin).
- **Environment variables:** Protected via `.gitignore` (`config/database.php`, `config/ai.php`).
