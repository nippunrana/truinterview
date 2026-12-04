# Auth & Accounts (Email + Google Sign-In)

PHP sessions. `auth.php` holds the guards and login and registration. `google-auth/` holds Google Sign-In. `login.php`, `register.php` and `logout.php` are the pages.

## Decisions
- **Roles are `candidate`, `recruiter`, `admin`.** Self-registration, by email or Google, accepts only candidate or recruiter. `company_members.role = 'admin'` means company admin and is unrelated to `users.role`.
- **The role is cached in `$_SESSION['user']` at login** and never re-read from the DB. A role change or deleted user stays effective until logout.
- **A recruiter must have a `company_members` row.** Without one the dashboard locks them out. Registration creates the company and membership: `google-auth/handler.php` does it in a transaction; `register.php` does not.
- **Google accounts link to existing users by email only.** The Google `sub` is not stored and `email_verified` is not checked. A Google login with a matching email opens that existing account, whatever its role.
- **Google-only accounts have `has_password = FALSE`.** `changeUserPassword()` skips the current-password check for them, by design.

## Traps
- **`requireAuth()` always answers with an HTML 302 redirect** to the hardcoded `/truinterview/...` paths, even when the caller is a JSON endpoint. An endpoint that must return 401 JSON has to check `getCurrentUser()` itself, as `api/ai_settings.php` and `api/prepare_practice.php` do.
- **`index.php` is a redirect, not a landing page.** It sends visitors with an unfinished interview cookie to `interview.php` and everyone else to `/`. The landing markup and `landing.css` after the `exit()` never render.
- **Google Sign-In only works from root-level pages.** `google-auth/client.js` posts to a relative `google-auth/handler.php`, and the handler returns relative redirects.
- **The admin account is bootstrapped by hardcoded credentials** in `loginUser()`. Deleting that user row (for example via the admin viewer) re-creates it on the next login with the same source-code password.
- **There is no CSRF protection anywhere**, and logout works over GET. Don't assume a form is protected.

## Bans
- **Never** accept a role of `admin` from client input.
- **Never** relax the Google ID-token `aud` check against `GOOGLE_CLIENT_ID` in `google-auth/handler.php`.
- **Never** deploy publicly with the hardcoded admin bootstrap in `loginUser()` still active.
