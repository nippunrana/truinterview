# Candidate V2 Portal

The candidate home is `candidate-v2/`. It covers role profiles, global and per-profile resumes, levels, practice launch, and session history. The resume optimizer has its own spoke (`resume-optimizer.md`).

## Decisions
- **`candidate-v2.css` is the portal stylesheet.** `candidate.css` is legacy and is loaded only by `resume_optimizer.php`.
- **Profile progression is derived, not stored.** A profile counts as "optimized" only when `resume_data.optimization_changes` is non-empty. The rule that a profile must be optimized before practice is enforced only in the UI (`candidate-v2/index.php`); `api/prepare_practice.php` does not check it.
- **Profile and resume limits are enforced server-side**, in `createCandidateProfile()` and the upload handlers in `candidate-v2/ajax.php`. A UI-only change does not raise them.
- **Uploads are stored flat in `uploads/resumes/`**, and the DB stores paths relative to the project root. Validation is by extension only.

## JS ↔ PHP contracts (three conventions — match the endpoint you're in)
- `candidate-v2/ajax.php` dispatches on POST `action` and returns `{success, message}`.
- `candidate-v2/api/resume_optimizer_ajax.php` dispatches on `ajax_action` and returns `{success, data|message}`.
- `api/prepare_practice.php` and `api.php` return `{status: 'success'|'error', message}`, with HTTP 400 on error.

## Traps
- **The upload → extract → QA → fix pipeline is copy-pasted** across the profile and global upload/commit handlers in `candidate-v2/ajax.php`. A fix to one copy must be applied to all of them.
- **The role-slug logic is duplicated** in `createCandidateProfile()`, `resume_optimizer_ajax.php`, `candidate-v2/index.php` and both resume viewers. Some copies lowercase the slug and some don't. Change every copy together.
- **Functions in `assets/js/candidate-v2.js` are scoped inside the `initCandidateHub` closure.** Inline `onsubmit="joinInterview(…)"` handlers in `index.php` and `modals.php` cannot reach them; only the `addEventListener` path works. Expose a function on `window` before calling it from inline HTML.
- **Loading `candidate-v2/index.php` can trigger AI calls.** It retroactively backfills `detected_role` for profiles that lack it.
- **Abandoned `temp_*` uploads are never cleaned up.** A temp file stays when the user closes the name-mismatch modal without confirming.
- **Recruiter access to the resume viewers is a heuristic.** A recruiter can open a profile when its slug or category matches one of their company's active links.
- **All URLs are relative** (`../uploads/…`, `../api/…`, `ajax.php`). Moving a page to a different directory depth breaks them.

## Bans
- **Never** pass a client-supplied file path to a file read or `optimizer_extract_text()`. Resolve it against the user's own `getCandidateResumes()` list or an owned profile row first.
- **Never** act on a client-supplied `profile_id` or `session_id` without checking ownership (`getCandidateProfile($id, $userId)` or `WHERE … AND user_id = :user_id`).
