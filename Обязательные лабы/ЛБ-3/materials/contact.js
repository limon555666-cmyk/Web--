const contact = document.getElementById('contact-form');
contact.addEventListener('submit', (event) => {
    event.preventDefault();
    const data = new FormData(contact);
    const body = [
        'Имя: ' + data.get('name').trim(),
        'Почта: ' + data.get('email').trim(),
        '',
        data.get('message').trim(),
    ].join('\r\n');
    window.location.href = contact.getAttribute('action')
        + '?subject=' + encodeURIComponent('Сообщение с визитки')
        + '&body=' + encodeURIComponent(body);
});
