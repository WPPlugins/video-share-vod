/* Manual, private status refresh. No automatic polling or processing commands. */
(function () {
 'use strict';
 document.addEventListener('click', async function (event) {
  const button = event.target.closest('.vwvs-status-refresh');
  if (!button || button.disabled || !window.vwvsVideoStatus) return;
  const workspace = button.closest('.vwvs-status-workspace');
  if (!workspace) return;
  const cards = Array.from(workspace.querySelectorAll('[data-vwvs-status]')).slice(0, 10);
  const feedback = workspace.querySelector('.vwvs-status-feedback');
  if (!cards.length || !feedback) return;
  const config = window.vwvsVideoStatus;
  button.disabled = true;
  feedback.textContent = config.checking || 'Checking current files…';
  const data = new URLSearchParams({action: 'vwvs_video_status', nonce: config.nonce});
  cards.forEach(card => data.append('ids[]', card.dataset.vwvsStatus));
  const controller = new AbortController();
  const timeout = window.setTimeout(() => controller.abort(), 15000);
  try {
   const response = await fetch(config.url, {method: 'POST', credentials: 'same-origin', body: data, signal: controller.signal});
   const result = await response.json();
   if (!response.ok || !result.success || !Array.isArray(result.data.items)) throw new Error('status');
   result.data.items.forEach(item => {
    const card = cards.find(node => node.dataset.vwvsStatus === String(item.post_id));
    if (!card) return;
    [['.vwvs-status-label', 'label'], ['.vwvs-status-message', 'message'], ['.vwvs-status-publication', 'publication']].forEach(([selector, key]) => {
     const node = card.querySelector(selector);
     if (node && typeof item[key] === 'string') node.textContent = item[key];
    });
   });
   feedback.textContent = config.checked || 'Status checked. No processing jobs were started.';
  } catch (error) {
   feedback.textContent = config.failed || 'Status could not be checked. Reload this page and try again.';
  } finally {
   window.clearTimeout(timeout);
   button.disabled = false;
  }
 });
}());
