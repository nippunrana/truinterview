# Practice Question Prep & Post-Interview Evaluation

- **Question prep:** `api/prepare_practice.php`
- **Grading:** `evaluation_service.php`, called from `api.php` `complete`
- **Offline debug report:** `generate_session_report.php`

## Decisions
- **There are two prep paths.** Practice uses the candidate's own profile and resume, with the target level set one above the current level. An invite code uses the link's job role, description and minimum level. Ownership of `profile_id` is checked only on the practice path.
- **Prep returns the full Q&A, answers included, to the browser.** The candidate modal offers a "Copy JSON" button for it.
- **A misconduct closure skips the LLM.** When `closure_reason = 'misconduct'`, `complete` writes hardcoded zero scores instead of calling the evaluator.
- **`generate_session_report.php` is CLI-only.** It stitches `uploads/ai_debug/` logs into a per-session markdown report, so it only has data when `AI_DEBUG=true`.

## Traps
- **Invite-code prep does not check link expiry or attempts.** `interview.php`, `interview_room.php` and `api.php` `start` each repeat those checks separately.
- **`session_debug_report.md` in the repo root is a stale generated artifact.** It is from the old provider and contains real candidate data. It is not documentation.
- **Evaluation scores are read by key name** (`communication_score`, `problem_solving_score`, `code_quality_score`) in `api.php`, `candidate-v2/report.php` and `recruiter/report.php`. Renaming them in the evaluator prompt breaks all three.
