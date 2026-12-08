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

document.getElementById('greet').addEventListener('click', () => {
    const name = window.prompt('Как вас зовут?')?.trim();
    if (name) window.alert('Привет, ' + name + '!');
});

document.getElementById('press').addEventListener('click', () => {
    window.alert('Кнопка нажата!');
});

let clicks = 0;
const output = document.getElementById('clicks');
document.getElementById('count').addEventListener('click', () => {
    clicks += 1;
    output.value = String(clicks);
});
