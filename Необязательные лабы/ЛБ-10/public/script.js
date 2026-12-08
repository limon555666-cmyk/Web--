console.log('Привет, мир!');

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
