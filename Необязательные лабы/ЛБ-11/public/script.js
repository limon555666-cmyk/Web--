console.log('Привет, мир!');

const accountLink = document.getElementById('account-link');
if (accountLink && /^https?:$/.test(window.location.protocol) && window.location.pathname === '/profile.html') {
    accountLink.hidden = false;
}

document.getElementById('greet').addEventListener('click', () => {
    const name = prompt('Как вас зовут?')?.trim();
    if (name) alert('Привет, ' + name + '!');
});

document.getElementById('myBtn').addEventListener('click', () => {
    alert('Кнопка нажата!');
});

let count = 0;
const clicks = document.getElementById('clicks');
document.getElementById('count').addEventListener('click', () => {
    count += 1;
    clicks.value = count;
    console.log(count);
});
