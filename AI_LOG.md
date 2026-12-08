# AI Log

| Date | Feature | AI used? | Notes |
|------|---------|----------|-------|
| 2026-11-14 | Signup with password hashing | Yes | Used AI to draft the signup form with server-side validation and duplicate-email handling. Default role volunteer; password hashed with password_hash(); UNIQUE(email) caught as a backstop. |
| 2026-11-14 | Login and logout | Yes | AI drafted the login page and logout flow. Used password_verify(); session_regenerate_id(true) before writing session; identical error message for unknown email and wrong password. |
| 2026-11-15 | Change password | No | Made the change password page. Requires the current password and verifies it with `password_verify()` before hashing the new one with `password_hash()`. |
| 2026-12-05 | Assistant model call with output validation (Step 13.3) | Yes | AI drafted the Groq API call, JSON-mode prompt, and output validation. Eligibility (open roles, overlap, no-show) computed in PHP before the model sees anything; the model only ranks from that set. Returned role_ids not in the PHP candidate list are dropped. Config key in gitignored config/ai.php; committed template is config/ai.example.php. |

| 2026-12-05 | Smart application assistant (Phase 13, Steps 13.1–13.6) | Yes | AI drafted the UI, the three tool functions (get_open_roles, get_my_shifts, check_overlap), the Groq call with JSON mode, the 4-round tool-calling loop, and the fallbacks. Eligibility — open roles, capacity, overlap, no-show block — is always computed in PHP (`Assistant::eligibleRoles`), and the model only ranks from that set; returned role_ids not in the PHP candidate list are dropped. Groq API key in gitignored config/ai.php; committed template is config/ai.example.php. Rate limit: 10 requests/user/hour via ai_requests table. |