# AI Usage Log — CrewLink

This document tracks the usage of Artificial Intelligence during the development of CrewLink. 

AI was used as a **pair-programming assistant** (via Claude) to generate boilerplate, suggest architectural patterns, and debug errors. All AI-generated code was reviewed, tested locally, and integrated manually by the developer.

## Log

| Date | Feature / Step | AI Used? | Notes |
| :--- | :--- | :--- | :--- |
| 2026-11-14 | **Signup with password hashing** | Yes | AI drafted the form and server-side validation. Passwords are hashed via `password_hash()`. AI suggested catching the `PDOException` for the `UNIQUE(email)` constraint to prevent duplicate registrations during a race condition. |
| 2026-11-14 | **Login and logout** | Yes | AI drafted the login flow. Developer implemented `session_regenerate_id(true)` to prevent session fixation and ensured identical error messages for wrong email/password to prevent enumeration. |
| 2026-11-20 | **Event Class & CRUD**  | Yes | AI generated the initial PDO prepared statements for creating and updating events. AI helped debug a `PDO::PARAM_INT` issue when binding `LIMIT` and `OFFSET` for pagination. |
| 2026-11-24 | **Role slots validation** | Yes | AI suggested querying `acceptedCount` before allowing an organizer to lower the `slots_needed` below the number of already accepted volunteers. |
| 2026-11-28 | **Overlapping shift check**  | Yes | AI provided the SQL logic: `r.shift_start < :new_end AND r.shift_end > :new_start`. Developer tested boundary conditions (e.g., shifts touching at 10:00 AM do not overlap). |
| 2026-12-02 | **Concurrency safe accept**  | Yes | AI drafted the transaction. Developer implemented `SELECT ... FOR UPDATE` on the role row to prevent two organizers from accepting the last slot simultaneously. |
| 2026-12-02 | **Check-in and check-out**  | **No** | **Written entirely by the developer without AI.** Required enforcing the time window (`NOW()` must be between `shift_start` and `shift_end`) and handling the `UNIQUE(application_id)` constraint. |
| 2026-12-03 | **No-show marking** | Yes | AI suggested using a database transaction and relying on the `UNIQUE(application_id)` to make the no-show increment idempotent (cannot double-count). |
| 2026-12-03 | **Announcement visibility**  | Yes | AI provided the complex SQL subquery to filter role-targeted announcements based on whether the volunteer has an `accepted` application for that role. |
| 2026-12-04 | **CSRF Protection**  | Yes | AI generated the token generation and verification functions (`hash_equals`). Developer manually added the hidden inputs to all forms and the `X-CSRF-Token` header to all Fetch calls. |
| 2026-12-04 | **Login Attempt Limit**  | Yes | AI suggested the rolling window logic (`NOW() - INTERVAL 15 MINUTE`) and the database schema for `login_attempts`. |
| 2026-12-05 | **Smart Assistant (Agentic)**  | Yes | AI assisted with the Groq API payload structure and the 4-round tool-calling loop. **Crucially**, the AI does not decide eligibility: PHP computes the eligible roles first, and any hallucinated role IDs from the model are dropped before reaching the UI. |
| 2026-12-08 | **Local MCP Server**  | Yes | AI provided the initial boilerplate for the JSON-RPC standard. Developer built a standalone STDIO server (`mcp/server.php`) exposing Events, Roles, and Stats to local clients like Claude Desktop. |


---

## Core Features Built *Without* AI
As per the project guidelines, specific core logic was intentionally written manually to demonstrate understanding of the underlying concepts:
1. **The Database Schema:** The ER diagram and `schema.sql` were designed manually.
2. **Check-in / Check-out logic :** The time-window comparison and Fetch integration were written manually.
3. **CSRF Implementation:** While AI generated the helper functions, adding the `csrfField()` to every form and the `X-CSRF-Token` header to every JS Fetch request was done manually.
4. **UI & CSS Polish:** The custom `style.css` (Bootstrap overrides, shadows, hover effects) was written manually.