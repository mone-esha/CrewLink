# AI Log

| Date | Feature | AI used? | Notes |
|------|---------|----------|-------|
| 2026-11-14 | Signup with password hashing | Yes | Used AI to draft the signup form with server-side validation and duplicate-email handling. Default role volunteer; password hashed with password_hash(); UNIQUE(email) caught as a backstop. |
| 2026-11-14 | Login and logout | Yes | AI drafted the login page and logout flow. Used password_verify(); session_regenerate_id(true) before writing session; identical error message for unknown email and wrong password. |