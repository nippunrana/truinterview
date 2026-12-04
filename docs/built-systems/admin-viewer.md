# Admin PostgreSQL Schema & Data Viewer

- **Page:** `admin/index.php`
- **JSON API:** `admin/api.php`
- **Guard:** `requireAuth(['admin'])` on both

## Decisions
- **The table list is every table in the `public` schema**, read live from `information_schema`. There is no allowlist, so any new table appears in the viewer automatically. That includes `users` (password hashes) and `user_ai_settings` (encrypted keys).
- **Inserts and deletes are real.** Deletes are hard `DELETE`s, and inserts can create users with any role, `admin` included.

## Traps
- **`admin/api.php` accepts form posts as well as JSON, with no CSRF token.** Any page an admin visits can submit to it.
- **An unauthenticated JSON caller gets a 302 to the login page**, not a 401 (see `auth-and-accounts.md`).
- **Deleting the bootstrap admin row re-arms the hardcoded admin seed** in `loginUser()`.
