# Per-User Google AI Studio Key & Model Overrides

Candidates and recruiters can save their own Google AI Studio API key and, once saved, pick a model per task group (`groups` in `config/models.php`). Reversed the earlier "no per-user keys" decision (commit `7d08060`) on explicit product-owner request, 2026-12-04.

## Decisions
- **Whose key pays**: assessment sessions (with `interview_link_id`) use the **link creator's (recruiter's)** key; practice sessions use the candidate's key; invite-code question prep (`api/prepare_practice.php`) uses the recruiter's key. Resolution is `getAIKeyOwnerForSession()` in `ai_user_settings.php`, set per request via `aiSetKeyOwner()`.
- **Model overrides require the user's own key.** Users without a key always get the server key + `config/models.php` defaults; this protects the platform quota.
- **Overrides replace only the model id.** Per-task `max_tokens` / `temperature` from `config/models.php` still apply. Tasks without a `group` (e.g. `taxonomy_match`) are never overridden.
- **Model list is fetched live** from Google's native `/v1beta/models` (via `listAIModels()` in `ai_client.php`), which also validates the key on save. Submitted model ids are re-validated server-side against that list.
- **Consequence:** public invite links spend the recruiter's quota when the recruiter has saved a key, and a revoked/exhausted recruiter key breaks their candidates' interviews (no fallback, by design).

## Bans
- **Never** fall back to the server key when a user's saved key fails (revoked, quota, undecryptable). Surface the error instead — silent fallback defeats quota protection.
- **Never** return the stored key to the browser; only `api_key_last4`.
- **Never** store keys unencrypted. Encryption uses `AI_KEY_ENCRYPTION_SECRET`; changing/losing it makes every saved key unreadable (users must re-enter).
- **Never** store keys or model choices on `users` or `sessions` (legacy columns are dropped on every migrate; `sessions` has a rename-and-recreate block that loses unknown columns).
- **Never** add an AI entry point without calling `aiSetKeyOwner()` first — the default is the server key, so a missing call fails silently.
