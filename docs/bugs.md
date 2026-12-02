## Bug: cannot re-apply after cancelling

- **When:** Phase 8.5 testing
- **Symptom:** Volunteer cancels a pending application, then applying to the same role again returns "You have already applied to this role."
- **Cause:** `Application::apply()` treated any existing row (including `cancelled`/`rejected`) as a duplicate, and `UNIQUE (role_id, volunteer_id)` prevents a fresh insert.
- **Fix:** Reuse the existing row — reset to `pending` with `applied_at = NOW()` when prior status is `cancelled` or `rejected`. Only `pending`/`accepted` block re-application.