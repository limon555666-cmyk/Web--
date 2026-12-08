const status = document.getElementById('request-error');
document.body.addEventListener('htmx:beforeRequest', () => { status.textContent = ''; });
document.body.addEventListener('htmx:afterRequest', event => {
  const { elt, successful, xhr } = event.detail;
  if (successful && elt.matches('form[data-reset]')) elt.reset();
  if (!successful) status.textContent = xhr.status === 422 ? xhr.responseText : 'Запрос не выполнен.';
});
