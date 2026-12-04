<?php // partials/ai_settings_modal.php - Shared Google AI Studio key + model settings modal (candidate & recruiter). Opened by #btn-open-ai-settings. ?>
<div class="modal-overlay" id="ai-settings-modal">
  <div class="modal-content" style="max-width: 560px;">
    <h2 style="margin-bottom: var(--space-2);">Google AI Studio</h2>
    <p id="ai-settings-status" style="font-size: var(--text-sm); color: var(--color-text-secondary); margin-bottom: var(--space-4);">Loading...</p>
    <div id="ai-settings-message" style="display: none; font-size: var(--text-sm); margin-bottom: var(--space-4);"></div>

    <form id="ai-key-form" class="form-group">
      <label class="form-label" for="ai-api-key">Your API key</label>
      <div style="display: flex; gap: var(--space-2);">
        <input type="password" id="ai-api-key" class="form-input" placeholder="AIza..." autocomplete="off" style="flex: 1;" required>
        <button type="submit" class="btn btn-primary">Save key</button>
      </div>
      <div style="font-size: 0.75rem; color: var(--color-text-muted); margin-top: 4px;">
        Get a key at <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">aistudio.google.com/apikey</a>. Without one, the platform key and default models are used.
      </div>
    </form>

    <form id="ai-models-form" style="display: none; flex-direction: column; gap: var(--space-3); margin-top: var(--space-4);">
      <div id="ai-models-fields" style="display: flex; flex-direction: column; gap: var(--space-3);"></div>
      <div style="display: flex; justify-content: flex-end;">
        <button type="submit" class="btn btn-primary">Save models</button>
      </div>
    </form>

    <div style="display: flex; justify-content: space-between; gap: var(--space-3); margin-top: var(--space-5);">
      <button type="button" class="btn btn-outline" id="btn-remove-ai-key" style="display: none;">Remove my key</button>
      <button type="button" class="btn btn-outline" id="btn-close-ai-settings" style="margin-left: auto;">Close</button>
    </div>
  </div>
</div>
<script src="../assets/js/ai_settings.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/ai_settings.js'); ?>" defer></script>
