document.addEventListener('click', (e) => {
  const btn = e.target.closest('[data-confirm]');
  if (btn && !window.confirm(btn.dataset.confirm)) {
    e.preventDefault();
  }
});
