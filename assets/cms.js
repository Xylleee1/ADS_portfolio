'use strict';

document.documentElement.classList.add('js');
const sidebar = document.querySelector('.sidebar');
const menu = document.querySelector('[data-menu]');
menu?.addEventListener('click', () => {
  const open = menu.getAttribute('aria-expanded') !== 'true';
  menu.setAttribute('aria-expanded', String(open));
  sidebar.classList.toggle('open', open);
});
document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape' && sidebar?.classList.contains('open')) {
    sidebar.classList.remove('open');
    menu.setAttribute('aria-expanded', 'false');
    menu.focus();
  }
});

const unsaved = new Set();
const snapshots = new WeakMap();
const previews = new WeakMap();
const fingerprint = (form) => JSON.stringify(Array.from(new FormData(form), ([key, value]) => [
  key, value instanceof File ? [value.name, value.size, value.lastModified] : value
]));
for (const form of document.querySelectorAll('.settings-form')) snapshots.set(form, fingerprint(form));
function showDirty(form) {
  const indicator = form.querySelector('.dirty');
  if (!indicator) return;
  const changed = snapshots.get(form) !== fingerprint(form);
  indicator.hidden = !changed;
  if (changed) unsaved.add(form);
  else unsaved.delete(form);
}
function clearPreview(field) {
  const preview = field.querySelector('.local-preview');
  if (!preview) return;
  const url = previews.get(preview);
  if (url) URL.revokeObjectURL(url);
  previews.delete(preview);
  preview.removeAttribute('src');
  preview.hidden = true;
}
document.addEventListener('input', (event) => {
  const form = event.target.closest('.settings-form');
  if (form) showDirty(form);
});
document.addEventListener('change', (event) => {
  if (event.target.type !== 'file') return;
  const field = event.target.closest('.upload-field');
  if (!field) return;
  clearPreview(field);
  const file = event.target.files[0];
  if (file && /^image\/(jpeg|png|webp)$/.test(file.type)) {
    const preview = field.querySelector('.local-preview');
    const url = URL.createObjectURL(file);
    previews.set(preview, url);
    preview.src = url;
    preview.hidden = false;
  }
  showDirty(event.target.form);
});
document.addEventListener('reset', (event) => {
  const form = event.target;
  if (!form.matches('.settings-form')) return;
  for (const field of form.querySelectorAll('.upload-field')) clearPreview(field);
  form.querySelector('.form-feedback').textContent = '';
  queueMicrotask(() => showDirty(form));
});
window.addEventListener('beforeunload', (event) => {
  if (!unsaved.size) return;
  event.preventDefault();
  event.returnValue = '';
});

const dialog = document.querySelector('[data-confirm-dialog]');
function confirmAction(text) {
  if (!dialog || typeof dialog.showModal !== 'function') return Promise.resolve(window.confirm(text));
  if (dialog.open) return Promise.resolve(false);
  dialog.querySelector('[data-confirm-text]').textContent = text;
  dialog.returnValue = 'cancel';
  dialog.showModal();
  return new Promise((resolve) => dialog.addEventListener('close', () => resolve(dialog.returnValue === 'confirm'), { once: true }));
}
function useFeedback(form, text, error = false) {
  const feedback = form.querySelector('.form-feedback');
  feedback.classList.toggle('error', error);
  feedback.textContent = text;
}
function snapshotFields(form) {
  for (const field of form.elements) {
    if (field.type === 'file') field.value = '';
    else if (field.type === 'checkbox') field.defaultChecked = field.checked;
    else if (field instanceof HTMLSelectElement) {
      for (const option of field.options) option.defaultSelected = option.selected;
    } else if (field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement) field.defaultValue = field.value;
  }
  snapshots.set(form, fingerprint(form));
  showDirty(form);
}
async function refreshSavedForm(form, focusName) {
  const response = await fetch(location.href, { cache: 'no-store' });
  if (!response.ok) return null;
  const page = new DOMParser().parseFromString(await response.text(), 'text/html');
  const fresh = page.getElementById(form.id);
  if (!fresh) return null;
  for (const field of form.querySelectorAll('.upload-field')) clearPreview(field);
  form.replaceWith(fresh);
  snapshots.set(fresh, fingerprint(fresh));
  if (focusName) fresh.querySelector('button[type=submit]')?.focus({ preventScroll: true });
  return fresh;
}
document.addEventListener('submit', async (event) => {
  const form = event.target;
  if (!form.matches('[data-save]')) return;
  event.preventDefault();
  const button = form.querySelector('button[type=submit]');
  if (button.disabled) return;
  if (form.dataset.confirm && !await confirmAction(form.dataset.confirm)) return;
  const data = new FormData(form);
  const active = document.activeElement === button;
  const editing = Array.from(form.elements).filter((field) => !field.disabled);
  editing.forEach((field) => { field.disabled = true; });
  useFeedback(form, 'Saving…');
  try {
    const response = await fetch(form.action, { method: 'POST', body: data });
    const result = await response.json();
    if (!response.ok) {
      useFeedback(form, result.message || 'Changes could not be saved.', true);
      return;
    }
    unsaved.delete(form);
    if (result.redirect || result.reload) {
      if (result.redirect) location.assign(result.redirect);
      else location.reload();
      return;
    }
    editing.forEach((field) => { field.disabled = false; });
    snapshotFields(form);
    let updated = form;
    if (form.querySelector('input[type=file]')) {
      try { updated = await refreshSavedForm(form, active) || form; } catch { updated = form; }
    }
    useFeedback(updated, result.message);
    const appearance = document.querySelector('.appearance-preview');
    if (appearance) appearance.src = appearance.getAttribute('src');
  } catch {
    useFeedback(form, 'The request failed. Check your connection and try again.', true);
  } finally {
    editing.forEach((field) => { field.disabled = false; });
  }
});

const filters = document.querySelector('[data-filters]');
function filterRows() {
  const search = filters.querySelector('[data-search]').value.toLocaleLowerCase().trim();
  const criteria = Array.from(filters.querySelectorAll('[data-filter]'), (field) => [field.dataset.filter, field.value]);
  let visible = 0;
  for (const row of document.querySelectorAll('[data-row]')) {
    const matches = row.textContent.toLocaleLowerCase().includes(search) && criteria.every(([name, value]) => !value || row.dataset[name] === value);
    row.hidden = !matches;
    if (matches) visible++;
  }
  document.querySelector('[data-no-results]').hidden = visible !== 0;
}
filters?.addEventListener('input', filterRows);
filters?.addEventListener('change', filterRows);
