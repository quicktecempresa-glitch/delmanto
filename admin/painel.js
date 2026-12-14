const editor = document.querySelector('.editor');
if (editor) {
  const cover = document.querySelector('#preview-cover');
  const initialCover = cover.getAttribute('src');
  let previewUrl;
  function refresh() {
    for (const node of editor.querySelectorAll('[data-preview]')) {
      const key = node.dataset.preview;
      node.textContent = editor.elements[key].value.trim() || (key === 'title' ? 'Título do livro' : '');
    }
    const draft = editor.elements.status.value === 'draft';
    editor.querySelector('#save').textContent = draft ? 'Salvar rascunho' : 'Salvar e publicar';
    editor.elements.slot.disabled = draft;
  }
  editor.elements.cover.addEventListener('change', () => {
    const file = editor.elements.cover.files[0];
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = file ? URL.createObjectURL(file) : null;
    cover.hidden = !(previewUrl || initialCover);
    if (!cover.hidden) cover.src = previewUrl || initialCover;
    document.querySelector('#empty-cover').hidden = !cover.hidden;
    editor.elements.cover.setCustomValidity(file && file.size > 5242880 ? 'Escolha uma imagem de até 5 MB.' : '');
  });
  editor.addEventListener('input', refresh);
  refresh();
}
