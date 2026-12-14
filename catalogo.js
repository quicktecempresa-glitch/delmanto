// Some hosts serve index.html first. Load the same markup used by index.php there.
const placeholder = document.querySelector('[data-load-books]');
if (placeholder) {
  fetch('./index.php?livros=1', {cache:'no-store'})
    .then(response => {
      if (!response.ok || !response.headers.get('content-type')?.startsWith('text/html')) {
        throw new Error('Catálogo indisponível');
      }
      return response.text();
    })
    .then(html => { placeholder.parentElement.innerHTML = html; })
    .catch(() => { placeholder.textContent = 'Não foi possível carregar os livros. Atualize a página para tentar novamente.'; });
}
