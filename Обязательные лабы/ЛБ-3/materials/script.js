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
