## Bug: cannot re-apply after cancelling

- **Symptom:** Volunteer cancels a pending application, then applying to the same role again returns "You have already applied to this role."
- **Cause:** `Application::apply()` treated any existing row (including `cancelled`/`rejected`) as a duplicate, and `UNIQUE (role_id, volunteer_id)` prevents a fresh insert.
- **Fix:** Reuse the existing row — reset to `pending` with `applied_at = NOW()` when prior status is `cancelled` or `rejected`. Only `pending`/`accepted` block re-application.

## Bug: check-in buttons shown for a past event's ended shift

- **Symptom:** Volunteer's My Applications page showed Check in / Check out buttons for an accepted role whose shift had already ended (Cleanup Day, Nov 2025). Clicking them would fail with "The shift has already ended."
- **Cause:** `pages/my_applications.php` only checked `status === 'accepted'` before rendering the buttons; it didn't check whether `now()` is inside the shift window. The server-side `Checkin::checkIn` does check the window, so the UI offered an action that the server would reject.
- **Fix:** Hide the buttons unless `now()` is between `shift_start` and `shift_end`. Show "Shift ended" or "Starts …" instead. Also marked the past seed event as `status='closed'` so the event detail badge is accurate.