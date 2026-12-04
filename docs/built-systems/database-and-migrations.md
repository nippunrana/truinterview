# Database & Migrations

PostgreSQL via PDO. Schema and migrations are one function: `initSchema()` in `db.php`. `db_schema.md` is outdated — read `db.php`.

## Decisions
- **Migrations run only from the CLI** (`php db.php migrate`). Web requests never touch the schema.
- **`initSchema()` is the whole migration history.** It re-runs every `ADD COLUMN IF NOT EXISTS`, every `DROP`, and every backfill on each run. There is no versioning table.
- **Global resumes are a JSON array stored in `users.resume_path`.** Older rows hold a plain path string. Always read through `getCandidateResumes()`, which handles both shapes.
- **Profile resume fields are stored twice**: as columns on `candidate_profiles` and inside its `resume_data` JSON. Write through `updateCandidateProfileResume()`, which keeps both in sync.

## Traps
- **Rename-and-recreate blocks lose columns.** `initSchema()` contains "reorder columns" blocks for `sessions` and `candidate_profiles`. Each renames the table, recreates it from a **hardcoded column list**, copies that list across, then drops the old table. Any column missing from those lists is gone if a block ever fires. Columns added later in `initSchema()` come back empty, not restored. When you add a column to either table, add it to both the `CREATE` and `INSERT … SELECT` lists, or delete the reorder block.
- **Migration failures are silent.** Large parts of `initSchema()` sit inside `try { … } catch { // Fail silently }`, so "migrated successfully" does not mean every step ran. Inspect the schema after migrating.
- **Migrating calls the LLM.** The category backfill for active interview links calls `matchRoleToCategory()`, so it needs `GEMINI_API_KEY` and network access. Failures are skipped silently.
- **`updateCandidateProfileResume()` makes an AI call.** Passing `$detectedRole` triggers a category re-match through the LLM. The caller must have called `aiSetKeyOwner()` first (see `user-ai-keys.md`).
- **Session `current_status` has no DB constraint.** The valid values and transitions exist only in `api.php` and `conduct_service.php` (see `interview-room.md`).

## Bans
- **Never** call `initSchema()` from a web request.
- **Never** write SQLite queries; `db.sqlite` is an empty stray file.
- **Never** reuse column names that `initSchema()` drops. They are dropped again on every migrate.
