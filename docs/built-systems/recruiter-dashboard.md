# Recruiter Dashboard & Invite Links

- **Dashboard:** `recruiter/index.php`, a single page whose POST handlers sit at the top
- **Report page:** `recruiter/report.php`

## Decisions
- **The invite code is the only secret.** It is a short code generated with `str_shuffle()` (not cryptographically secure) and looked up case-insensitively among active links.
  - `is_public` only controls whether the link is listed in the candidate portal; a private code works for anyone who has it.
  - `candidate_email` is only a form prefill.
- **Share URLs are built from `PHP_SELF`**, so they follow whatever base path the app is hosted under. They carry no `profile_id`, so a candidate who opens one directly gets a session with no questions (see `interview-room.md`).
- **Link creation runs an AI category match.** Failures, and matches below the threshold, leave the category empty silently.

## Traps
- **Expiry and attempt checks are duplicated** in `interview.php`, `interview_room.php` and `api.php` `start`. Change all three together.
  - The attempt increment is not atomic, so concurrent starts can exceed the limit.
- **Expiry is date-only.** A link expires at 00:00 server time at the start of the chosen day.
- **The settings form still writes legacy TruGen key columns.** Nothing reads them at runtime, and its help text about invitees not needing to log in is false.
- **Proctor snapshots in `recruiter/report.php` are linked directly from `uploads/`.**
- **The talent pool and resume-viewer access are not scoped to the recruiter's company.** Any recruiter sees candidates whose role or category matches one of their active links. Confirm with the product owner whether that is intended before changing it.
- **A recruiter with no `company_members` row gets an access-denied page** (see `auth-and-accounts.md`).

## Bans
- **Never** build new recruiter features on TruGen settings.
