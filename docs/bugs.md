# Bugs Found and Fixed

This document logs real bugs encountered during development and the solutions applied.

## 1. Bug: Cannot re-apply after cancelling
- **Symptom:** Volunteer cancels a pending application, then applying to the same role again returns "You have already applied to this role."
- **Cause:** `Application::apply()` treated any existing row (including `cancelled`/`rejected`) as a duplicate, and `UNIQUE (role_id, volunteer_id)` prevents a fresh insert.
- **Fix:** Reuse the existing row — reset to `pending` with `applied_at = NOW()` when prior status is `cancelled` or `rejected`. Only `pending`/`accepted` block re-application.

## 2. Bug: Check-in buttons shown for a past event's ended shift
- **Symptom:** Volunteer's My Applications page showed Check in / Check out buttons for an accepted role whose shift had already ended (Cleanup Day, Nov 2025). Clicking them would fail with "The shift has already ended."
- **Cause:** `pages/my_applications.php` only checked `status === 'accepted'` before rendering the buttons; it didn't check whether `now()` is inside the shift window. The server-side `Checkin::checkIn` does check the window, so the UI offered an action that the server would reject.
- **Fix:** Hide the buttons unless `now()` is between `shift_start` and `shift_end`. Show "Shift ended" or "Starts …" instead. Also marked the past seed event as `status='closed'` so the event detail badge is accurate.

## 3. Bug: Event cards stacking vertically instead of side-by-side
- **Symptom:** The Events page showed a long list of events where each card took up 100% of the page width, instead of showing a nice grid (2 or 3 cards per row).
- **Cause:** The HTML structure in `pages/events.php` was missing Bootstrap's grid classes. The `<div class="card">` elements were not wrapped inside a `<div class="row">` and individual `<div class="col-md-6 col-lg-4">` columns. Additionally, there was a duplicate `<div class="card-body">` block that broke the layout.
- **Fix:** Wrapped the loop in `<div class="row g-3">`, added the `col-md-6 col-lg-4` classes to each card, and removed the duplicate HTML block.

## 4. Bug: Assistant showing "No open roles" despite roles existing
- **Symptom:** The AI Assistant returned "There are no open roles you are eligible for right now" even though there were open roles in the database.
- **Cause:** The SQL query inside `Assistant::listOpenRoles()` used a `HAVING` clause. In MySQL, `HAVING` can silently fail or drop rows if it references aliases (like `accepted` and `mine`). Additionally, the PDO `:vid` parameter was used multiple times, causing a `SQLSTATE[HY093]: Invalid parameter number` crash.
- **Fix:** Rewrote the query to use standard `WHERE` subqueries instead of `HAVING`, and used unique parameter names (`:vid1`, `:vid2`) to satisfy PDO's strict binding rules.

## 5. Bug: Timezone mismatch causing "Shift not started" error
- **Symptom:** Checking in for a shift always failed with "The shift has not started yet", even when the current time was clearly inside the shift window.
- **Cause:** PHP's default timezone (`UTC`) was different from MySQL's local timezone (`Asia/Dhaka`). When the code compared `new DateTime()` (PHP) with `shift_start` (MySQL), it was comparing times that were 6 hours apart.
- **Fix:** Added `date_default_timezone_set('Asia/Dhaka');` to the top of `includes/helpers.php` to ensure PHP and MySQL were on the same clock.

## 6. Bug: Groq AI HTTP 429 (Rate Limit) and HTTP 400 (Tool Choice)
- **Symptom:** The AI Assistant worked once, then returned "The assistant is unavailable". Logs showed `HTTP 429: Rate limit reached` and later `HTTP 400: Tool choice is none, but model called a tool`.
- **Cause:** 
  1. The tool-calling loop sent too many tokens too quickly, hitting Groq's free-tier limit of 8,000 TPM.
  2. We tried to force the AI to give a final answer using `tool_choice: 'none'`, but the model ignored it and called a tool anyway, causing a 400 error.
- **Fix:** Limited the loop to 3 rounds and added `sleep(2)` between rounds. Instead of setting `tool_choice: 'none'`, we completely removed the `$tools` array from the payload on the final round to force the model to output JSON.