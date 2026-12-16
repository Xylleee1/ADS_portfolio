'use strict';

document.documentElement.classList.add('js');
const menu = document.querySelector('[data-menu]');
const navigation = document.querySelector('#site-nav');
if (menu && navigation) {
  const setMenu = (open) => {
    menu.setAttribute('aria-expanded', String(open));
    navigation.classList.toggle('open', open);
  };
  menu.addEventListener('click', () => setMenu(menu.getAttribute('aria-expanded') !== 'true'));
  navigation.addEventListener('click', (event) => {
    if (event.target.closest('a')) setMenu(false);
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu.getAttribute('aria-expanded') === 'true') {
      setMenu(false);
      menu.focus();
    }
  });
  const links = Array.from(navigation.querySelectorAll('[data-section]'));
  const setCurrent = (key) => {
    for (const link of links) {
      if (link.dataset.section === key) link.setAttribute('aria-current', 'location');
      else link.removeAttribute('aria-current');
    }
  };
  if ('IntersectionObserver' in window && links.length) {
    const observer = new IntersectionObserver((entries) => {
      const next = entries.find((entry) => entry.isIntersecting);
      if (next) setCurrent(next.target.id);
    }, { rootMargin: '-18% 0px -55% 0px' });
    for (const link of links) {
      const section = document.getElementById(link.dataset.section);
      if (section) observer.observe(section);
    }
  }
}
const filters = document.querySelector('[data-project-filters]');
if (filters) {
  const cards = Array.from(document.querySelectorAll('[data-project]'));
  const count = document.querySelector('[data-project-count]');
  filters.hidden = false;
  filters.addEventListener('click', (event) => {
    const selected = event.target.closest('button');
    if (!selected) return;
    for (const button of filters.querySelectorAll('button')) button.setAttribute('aria-pressed', String(button === selected));
    for (const card of cards) card.hidden = Boolean(selected.dataset.category && card.dataset.category !== selected.dataset.category);
    const visible = cards.filter((card) => !card.hidden).length;
    count.textContent = visible + (visible === 1 ? ' project' : ' projects');
  });
}
const contact = document.querySelector('[data-contact]');
contact?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const button = contact.querySelector('button[type=submit]');
  const feedback = contact.querySelector('.form-feedback');
  button.disabled = true;
  feedback.classList.remove('error');
  feedback.textContent = 'Sending…';
  try {
    const response = await fetch(contact.action, { method: 'POST', body: new FormData(contact) });
    const result = await response.json();
    feedback.textContent = result.message;
    feedback.classList.toggle('error', !response.ok);
    if (response.ok) contact.reset();
  } catch {
    feedback.classList.add('error');
    feedback.textContent = 'The message could not be sent. Try again.';
  } finally {
    button.disabled = false;
  }
});
