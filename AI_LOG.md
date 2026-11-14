# AI Log

| Date | Feature | AI used? | Notes |
|------|---------|----------|-------|
| 2026-11-14 | Signup with password hashing | Yes | Used AI to draft the signup form with server-side validation and duplicate-email handling. Default role volunteer; password hashed with password_hash(); UNIQUE(email) caught as a backstop. |