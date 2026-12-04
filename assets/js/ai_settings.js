// ai_settings.js - Google AI Studio key + per-group model settings modal (partials/ai_settings_modal.php)
(() => {
  const ENDPOINT = '../api/ai_settings.php';
  const modal = document.getElementById('ai-settings-modal');
  const openBtn = document.getElementById('btn-open-ai-settings');
  if (!modal || !openBtn) return;

  const statusEl = document.getElementById('ai-settings-status');
  const messageEl = document.getElementById('ai-settings-message');
  const keyForm = document.getElementById('ai-key-form');
  const keyInput = document.getElementById('ai-api-key');
  const modelsForm = document.getElementById('ai-models-form');
  const modelsFields = document.getElementById('ai-models-fields');
  const removeBtn = document.getElementById('btn-remove-ai-key');

  const showMessage = (text, isError) => {
    messageEl.textContent = text || '';
    messageEl.style.display = text ? 'block' : 'none';
    messageEl.style.color = isError ? 'var(--color-danger)' : 'var(--color-success)';
  };

  const post = async (params) => {
    const res = await fetch(ENDPOINT, { method: 'POST', body: new URLSearchParams(params) });
    return res.json();
  };

  const renderModels = (data) => {
    modelsFields.innerHTML = '';
    Object.entries(data.groups).forEach(([group, label]) => {
      const wrapper = document.createElement('div');
      wrapper.className = 'form-group';
      wrapper.style.marginBottom = '0';

      const labelEl = document.createElement('label');
      labelEl.className = 'form-label';
      labelEl.textContent = label;

      const select = document.createElement('select');
      select.className = 'form-input';
      select.name = `models[${group}]`;
      select.add(new Option('Platform default', ''));
      data.available.forEach((m) => select.add(new Option(`${m.name} (${m.id})`, m.id)));
      select.value = data.selected[group] || '';

      wrapper.append(labelEl, select);
      modelsFields.appendChild(wrapper);
    });
  };

  const load = async () => {
    statusEl.textContent = 'Loading...';
    modelsForm.style.display = 'none';
    removeBtn.style.display = 'none';
    try {
      const data = await fetch(ENDPOINT).then((r) => r.json());
      if (!data.success) {
        // Saved key may be revoked or undecryptable: let the user replace or remove it.
        statusEl.textContent = 'Your saved key could not be used.';
        showMessage(data.message, true);
        removeBtn.style.display = '';
        return;
      }
      if (data.has_key) {
        statusEl.textContent = `Using your key ending in ••••${data.key_last4}. Enter a new key below to replace it.`;
        renderModels(data);
        modelsForm.style.display = 'flex';
        removeBtn.style.display = '';
      } else {
        statusEl.textContent = 'Using the platform key and default models.';
      }
    } catch (err) {
      statusEl.textContent = '';
      showMessage('Network error while loading AI settings.', true);
    }
  };

  const withBusy = async (button, fn) => {
    button.disabled = true;
    try {
      await fn();
    } catch (err) {
      showMessage('Network error. Please try again.', true);
    } finally {
      button.disabled = false;
    }
  };

  openBtn.addEventListener('click', () => {
    showMessage('');
    keyInput.value = '';
    modal.classList.add('active');
    load();
  });
  document.getElementById('btn-close-ai-settings').addEventListener('click', () => modal.classList.remove('active'));
  modal.addEventListener('click', (e) => { if (e.target === modal) modal.classList.remove('active'); });

  keyForm.addEventListener('submit', (e) => {
    e.preventDefault();
    withBusy(keyForm.querySelector('button[type="submit"]'), async () => {
      showMessage('Checking key with Google...');
      const data = await post({ action: 'save_key', api_key: keyInput.value });
      showMessage(data.message, !data.success);
      if (data.success) {
        keyInput.value = '';
        await load();
      }
    });
  });

  modelsForm.addEventListener('submit', (e) => {
    e.preventDefault();
    withBusy(modelsForm.querySelector('button[type="submit"]'), async () => {
      const params = new URLSearchParams(new FormData(modelsForm));
      params.append('action', 'save_models');
      const data = await post(params);
      showMessage(data.message, !data.success);
    });
  });

  removeBtn.addEventListener('click', () => {
    if (!confirm('Remove your Google AI Studio key? The platform key and default models will be used again.')) return;
    withBusy(removeBtn, async () => {
      const data = await post({ action: 'delete' });
      showMessage(data.message, !data.success);
      if (data.success) await load();
    });
  });
})();
