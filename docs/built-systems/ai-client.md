# AI Client & Task Registry

- **Transport:** `ai_client.php`
- **Providers and task models:** `config/models.php`
- **Prompts and domain helpers:** `ai_service.php`, plus the `*_service.php` files
- **Per-user keys:** see `user-ai-keys.md`

## Decisions
- **There are two layers, not two rival clients.**
  - `ai_client.php` is the only file that talks to the LLM provider. It is required by `ai_service.php`, and by `api/ai_settings.php` for key validation.
  - Feature code requires `ai_service.php`.
- **Every LLM call names a task key from `config/models.php`.** An unknown key throws, so add new keys there.

## Traps
- **Including `ai_service.php` starts a PHP session** as a side effect.
- **`queryVision()`, `queryChat()` and `getInterviewSystemPrompt()` in `ai_service.php` have no callers.** The live interview chat is `queryChatWithTools()` in `conduct_service.php`.
- **AI calls hide in places that don't look like AI code:**
  - `updateCandidateProfileResume()` in `db.php`
  - the `php db.php migrate` backfill
  - the page load of `candidate-v2/index.php`
- **`AI_DEBUG=true` writes full prompts, responses and rendered resume pages to `uploads/ai_debug/`.** That is real candidate data inside the web root.
- **`<think>` blocks are stripped from responses** in `extractAIText()`. Code that needs the model's reasoning won't see it.

## Bans
- **Never** call an LLM endpoint with your own `curl` from feature code. Go through `callAI()` / `callAIRaw()`.
- **Never** leave `AI_DEBUG=true` on in production.
