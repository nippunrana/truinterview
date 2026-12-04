# AI Resume Optimizer (Extract, QA, Gap Chat, XYZ Rewrite)

- **UI:** `candidate-v2/resume_optimizer.php` and `assets/js/resume_optimizer.js`
- **Endpoint:** `candidate-v2/api/resume_optimizer_ajax.php`
- **Logic:** `optimizer_service.php`
- **Viewers and export:** `candidate-v2/resume_viewer.php`, `candidate-v2/optimized_resume_viewer.php`, `candidate-v2/export_pdf.php`

## Decisions
- **The server is stateless across optimizer steps.** The full `resume_text` round-trips through the browser on every step. The step order is enforced only by `state.currentStep` in `resume_optimizer.js`.
- **PDF export is the browser's print dialog.** `export_pdf.php` renders the markdown client-side with `marked`, loaded from a CDN, then calls `window.print()`. There is no server-side PDF renderer.
- **PDF text extraction is vision-based**: pages are rendered to images with `pdfToContentParts()` (needs `php-imagick`) and sent to the LLM. Only the first few pages are sent, so longer resumes are silently truncated.

## Traps
- **`verified_dates` must be the exact output of `optimizer_verify_dates_math()`.** `optimizer_generate_rewrite()` indexes into it without null checks.
- **`optimizer_verify_dates_math()` uses a hardcoded "now".** Roles that end in "Present" do not keep accruing time.
- **An empty `changes` array from the rewrite still saves.** But it leaves the profile permanently "not optimized" (see `candidate-portal.md`).
- **The "Yes, this is my target role" path sends a placeholder job description**, a generic sentence built from the role title. It is saved as `user_entered_description` and later fed to question generation as if it were a real job description.
- **`export_pdf.php` echoes the resume text raw into a `<script type="text/plain">` block.** Resume content containing `</script>` breaks the page.
- **LLM output is inserted with `innerHTML`** in `resume_optimizer.js` (e.g. the alignment summary).

## Bans
- **Never** bypass `callAI()` for extraction or rewrite calls. Add new steps as task keys in `config/models.php` with a `group` (see `user-ai-keys.md`).
