
***

### 2. `DESIGN.md`


```markdown
# CrewLink — Design Document

## 1. Design System and UI Framework
CrewLink uses **Bootstrap 5.3** as the foundational CSS framework, loaded via CDN for simplicity and performance. The goal is a clean, modern, and accessible interface.

### Typography
- Primary font: **Inter** (Google Fonts), with a fallback to system sans-serif.
- Hierarchy is established using Bootstrap's built-in `.fs-`, `.h1` through `.h6`, and `.fw-bold` classes.

### Color Palette
- **Primary Brand:** Deep Blue (`#3b82f6`). Used for primary buttons, links, and active states.
- **Background:** Light Gray (`#f8f9fa`). Used globally to give the app a soft, modern feel.
- **Surfaces:** White (`#ffffff`) for cards and tables.
- **Status Colors (Bootstrap Semantics):**
  - **Success (Green):** Accepted applications, present check-ins.
  - **Warning (Yellow):** Pending applications, no-show alerts.
  - **Danger (Red):** Rejected applications, full roles, deleted items.

### Shadows and Layout
- Cards use a soft drop shadow (`box-shadow: 0 4px 6px rgba(0,0,0,0.05)`) and a border radius of `12px` to separate content from the background.
- Hovering over a card slightly raises it (`transform: translateY(-2px)`) to provide tactile feedback.

## 2. Responsive Design
- The app is fully responsive using Bootstrap's grid system.
- **Desktop:** Tables display full data. Sidebar actions (like Edit/Delete) sit in a horizontal row.
- **Mobile (< 768px):** Tables are wrapped in `.table-responsive` to allow horizontal scrolling without breaking the page width. Buttons wrap using `.flex-wrap` so they don't overflow the screen. The navbar collapses into a hamburger menu.

## 3. UX & Interaction Patterns
- **Asynchronous Actions:** Actions like "Accept", "Reject", and "Check In" use Fetch. The button displays a loading spinner and disables itself while waiting for the server, preventing double-clicks.
- **Form Validation:** Client-side validation (using HTML5 attributes and JavaScript) provides instant feedback. If a submission fails server-side, the page reloads and displays Bootstrap error messages (`.is-invalid` and `.invalid-feedback`) exactly next to the offending field.
- **Flash Messages:** Success or error messages (e.g., "Event created successfully") are passed via session and rendered at the top of the page in an alert box.
- **Empty States:** If a list has no items (e.g., no upcoming events), the UI shows a friendly message and a call-to-action button rather than a blank table.

## 4. Accessibility
- All form inputs have explicit `<label>` tags.
- Color is never the only indicator of meaning (e.g., status badges also contain text: "Accepted", "Full").
- Modals and alerts use proper ARIA roles (`aria-valuenow` for progress bars, `role="alert"` for messages).