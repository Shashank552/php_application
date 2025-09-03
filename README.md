# PHP Skills Test — Inventory Form (AJAX, JSON persistence)

## How to run
1. Extract this zip into a directory served by PHP (e.g., `htdocs/php_skills_test`).
2. Ensure the web server user has write permission to `data.json` (created automatically on first run).
3. Open `index.php` in your browser via your local server (e.g., `http://localhost/php_skills_test/index.php`).

## Tech
- PHP 8+ (should work on 7.4+)
- JSON file storage with file locking (`flock`).
- Bootstrap 5 via CDN.
- Fetch API for AJAX.
- Inline editing via Bootstrap Modal.

## Notes
- Rows are ordered by **Datetime submitted (latest first)**.
- The **Total value number** is computed as *Quantity × Price*.
- The table footer shows the **sum total** of all totals.
- Editing a row keeps the original submission datetime.
