# Live Interview Room, Conduct Tools & Proctoring

- **Runtime page:** `interview.php`
- **API:** `api.php`
- **AI conversation and tools:** `conduct_service.php`
- **Webcam check:** `proctor_service.php`
- **Browser JS:** `assets/js/interview.js`, `speech_engine.js`, `proctor.js`, `browser_proctor.js`
- **Speech:** see `speech-to-text.md`

## Decisions
- **`interview.php` is the only interview runtime.** `interview_room.php` is the pre-join page for invite codes: it calls `api/prepare_practice.php`, then redirects to `interview.php`.
- **The two proctor scripts both run and do different jobs.**
  - `proctor.js` watches the webcam with MediaPipe: face count and gaze.
  - `browser_proctor.js` runs the setup wizard and browser telemetry: tabs, fullscreen, clipboard, screen share, devices.
- **`api.php` has no login guard.** The session UUID is the only credential, read from GET first, then the `session_id` cookie, then the body. CORS is `*`.
- **The webcam AI check fails open.** `analyzeProctorSnapshot()` returns `confirmed = true` when the AI call fails. Browser-telemetry alerts skip the AI check entirely.
- **Proctoring and misconduct never auto-terminate.** The conduct-warning limit exists only in the prompt and tool result in `conduct_service.php`.
- **Evaluation is lazy.** It is generated on the first `api.php?action=complete` call that does not pass `fast=1`; `fast=1` only marks the session completed.
- **Level-up happens in the `complete` action** for practice sessions whose average score clears the threshold there. A session with almost no dialogue can still pass.

## Traps
- **`api.php` `conduct` clobbers status.** After the AI tool loop, its default branch sets `current_status = 'IN_PROGRESS'` unless the status is `COMPLETED`. That overwrites `TERMINATING` (set by `close_interview` → `closeSessionForMisconduct()`) and `MCQ_PROMPTING` (set by `start_mcq_phase`). A misconduct close therefore only sticks as `closure_reason`, which gives zero scores at `complete`. The UI keeps running, because it only reacts to `COMPLETED`.
- **Questions arrive through the PHP session, not the DB.**
  - `api/prepare_practice.php` stores generated Q&A in `$_SESSION['pending_qa_<profileId>']`, and `api.php?action=start` consumes it once.
  - Prep must run first, in the same PHP session.
  - The recruiter share URL (`interview.php?code=…` without `profile_id`) creates a session with no questions.
- **Session rows contain MCQ answers** (in `q_a`). `status` and `complete` return the full row; only `get_mcq_state` strips the answers.
- **The browser-alert type list is duplicated** in `assets/js/browser_proctor.js` and `api.php` (`proctor_alert`). Keep the two in sync.
- **`interview.js` must stay a classic script.**
  - `browser_proctor.js` calls `window.toggleScreenShare`.
  - `speech_engine.js` reads the inline `sessionId`.
  - Inline `onclick` handlers call top-level functions.
  - Converting it to a module breaks all of these.
- **Teardown logs a false alert.** `transitionToCompleted()` stops screen share before destroying the browser proctor, so every normal finish logs a critical `screen_share_stopped` alert.
- **Screen frames feed the interview chat.** If `uploads/sessions/<id>/latest.jpg` exists, every `conduct` turn uses the vision task and flattens the history into one message.
- **The interview page forces HTTPS** except on localhost, 127.0.0.1 and 192.168.x.x, because media APIs need a secure context. The setup wizard is Chromium-only and requires the Window Management API (`getScreenDetails`).
- **`interview.php` requires login (any role).** The recruiter settings copy claiming invitees need no login is stale, left over from TruGen.
- **`trugen_service.php` is still required.** `cleanSpeechText()` lives there and runs on every spoken reply. `greet_candidate` requires a `conversation_id`; the JS sends a placeholder that is stored in the legacy `trugen_conversation_id` column.
- **Some code is dead.** `trigger_mcq`, `submit_option` and `proctor_status` exist in `api.php`, but their JS callers are never invoked or don't exist.

## Bans
- **Never** add an `api.php` action that calls the LLM without `aiSetKeyOwner(getAIKeyOwnerForSession($session))` (see `user-ai-keys.md`).
- **Never** return `q_a` to the browser unfiltered from new code.
- **Never** delete `trugen_service.php` without first moving `cleanSpeechText()`.
