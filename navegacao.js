// Browsers opening the downloaded site from disk need the explicit index file.
if (location.protocol === 'file:') {
  for (const link of document.querySelectorAll('a[href]')) {
    const target = new URL(link.href);
    if (target.protocol === 'file:' && target.pathname.endsWith('/')) {
      target.pathname += 'index.html';
      link.href = target.href;
    }
  }
} else if (location.pathname.endsWith('/index.html')) {
  const directory = new URL('./', location.href);
  history.replaceState(history.state, '', directory.pathname + location.search + location.hash);
}
document.documentElement.classList.add('js');
const menu = document.querySelector('.menu');
const nav = document.querySelector('nav');
function toggleMenu(open) {
  nav.classList.toggle('show', open);
  menu.setAttribute('aria-expanded', String(open));
  menu.lastChild.textContent = open ? 'Fechar' : 'Menu';
}
menu.addEventListener('click', () => toggleMenu(menu.getAttribute('aria-expanded') !== 'true'));
nav.addEventListener('click', () => toggleMenu(false));
document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape' && nav.classList.contains('show')) {
    toggleMenu(false);
    menu.focus();
  }
});
const buttons = document.querySelectorAll('[data-chapter]');
const chapters = document.querySelectorAll('.chapter');
function showChapter(id) {
  for (const chapter of chapters) chapter.hidden = chapter.id !== id;
  for (const button of buttons) button.setAttribute('aria-pressed', String(button.dataset.chapter === id));
}
for (const button of buttons) {
  button.setAttribute('aria-controls', button.dataset.chapter);
  button.addEventListener('click', () => showChapter(button.dataset.chapter));
}
showChapter('origens');

const form = document.querySelector('.whatsapp-form');
if (form) {
  const {nome, telefone, email, mensagem} = form.elements;
  function whatsappNumber(value) {
    const raw = value.trim();
    if (!/^\+?[\d\s().-]+$/.test(raw)) return '';
    const digits = raw.replace(/\D/g, '');
    if (raw.startsWith('+') || digits.startsWith('00')) {
      const international = raw.startsWith('+') ? digits : digits.slice(2);
      return /^[1-9]\d{7,14}$/.test(international) ? international : '';
    }
    if (/^[1-9]\d{9,10}$/.test(digits)) return '55' + digits;
    return /^55[1-9]\d{9,10}$/.test(digits) ? digits : '';
  }
  form.addEventListener('input', event => event.target.setCustomValidity(''));
  form.addEventListener('submit', event => {
    event.preventDefault();
    const number = whatsappNumber(telefone.value);
    nome.setCustomValidity(nome.value.trim() ? '' : 'Informe seu nome.');
    telefone.setCustomValidity(number ? '' : 'Informe o DDD e o número. Para outros países, inclua + e o código do país.');
    mensagem.setCustomValidity(mensagem.value.trim() ? '' : 'Escreva sua mensagem.');
    if (!form.reportValidity()) return;
    const body = [
      'Nome: ' + nome.value.trim(),
      'Telefone: ' + telefone.value.trim(),
      'WhatsApp do contato: https://wa.me/' + number,
      'E-mail: ' + email.value.trim(),
      '',
      mensagem.value.trim()
    ].join('\n');
    window.location.assign(form.action + '?text=' + encodeURIComponent(body));
  });
  form.hidden = false;
}

const timeline = document.querySelector('.facebook-timeline');
if (timeline) {
  const frame = document.createElement('iframe');
  frame.title = 'Publicações recentes de Roberto Delmanto no Facebook';
  frame.loading = 'lazy';
  frame.height = '540';
  let lastWidth = 0;
  function renderTimeline() {
    if (!timeline.closest('details').open) return;
    const width = Math.min(500, Math.floor(timeline.clientWidth));
    if (width < 180 || width === lastWidth) return;
    lastWidth = width;
    const params = new URLSearchParams({href: timeline.dataset.page, tabs: 'timeline',
      width: String(width), height: frame.height, small_header: 'true', show_facepile: 'false'});
    frame.width = String(width);
    frame.src = 'https://www.facebook.com/plugins/page.php?' + params;
    if (!frame.isConnected) timeline.append(frame);
  }
  timeline.closest('details').addEventListener('toggle', renderTimeline);
  renderTimeline();
  if ('ResizeObserver' in window) new ResizeObserver(renderTimeline).observe(timeline);
}
