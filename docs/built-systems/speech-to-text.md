# Speech (TTS + Local STT)

- **TTS:** the browser's `speechSynthesis`, via `assets/js/speech_engine.js`
- **STT:** server-side, through `transcribeAudio()` in `ai_client.php`
- **Optional local server:** `whisper_server.py`

## Decisions
- **STT always goes through PHP.** The browser records audio with its own voice-activity detection, POSTs it to `api.php?action=transcribe`, and `transcribeAudio()` forwards it to `STT_SERVICE_URL`.
- **The browser's `SpeechRecognition` is not used.** It was replaced by recorded audio and server-side transcription when the self-hosted STT was introduced.
- **`STT_SERVICE_URL` points at a separate speech service** (`.env.example` calls it the Docker speech-service). `whisper_server.py` listens on a different port than the default URL. To use it, point `STT_SERVICE_URL` at it. It ignores the `language` field and is English-only.
- **Listening is half-duplex.** Audio is recorded only while the agent is not speaking and the mic is not muted.

## Traps
- **There is no fallback when STT fails.** The typed-input box in `interview.php` is wired up but always hidden, yet error placeholders tell the user to "type your response".
- **The STT service must be reachable from the PHP host**, not the browser.
- **`transcribe` does not look up a session.** It saves the upload under `uploads/temp/`, using the client's file extension, until the STT call returns. Transcription errors are appended to `uploads/debug_transcribe.log`.
- **TTS needs a keep-alive.** `speech_engine.js` pings `speechSynthesis` periodically to work around Chrome pausing long utterances. Don't remove it.

## Bans
- **Never** call the STT service from browser JS. Route through `api.php`, then `transcribeAudio()`.
