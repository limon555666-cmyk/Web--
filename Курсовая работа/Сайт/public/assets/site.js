const formatRubles = new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 0 });

for (const form of document.querySelectorAll('[data-calculator]')) {
    const departure = form.elements.departure;
    const people = form.elements.people;
    const output = form.querySelector('output');
    const update = () => {
        const capacity = Number(departure.selectedOptions[0]?.dataset.capacity || 1);
        people.max = String(capacity);
        if (Number(people.value) > capacity) people.value = String(capacity);
        output.value = people.validity.valid ? formatRubles.format(Number(form.dataset.price) * Number(people.value)) : '—';
    };
    departure.addEventListener('change', update);
    people.addEventListener('input', update);
    update();
}

for (const greeting of document.querySelectorAll('[data-greeting]')) {
    const hour = new Date().getHours();
    const salutation = hour < 6 ? 'Доброй ночи' : hour < 12 ? 'Доброе утро' : hour < 18 ? 'Добрый день' : 'Добрый вечер';
    greeting.textContent = salutation + ', ' + greeting.dataset.name + '!';
}

for (const countdown of document.querySelectorAll('[data-countdown]')) {
    const target = new Date(countdown.dataset.countdown + 'T08:00:00+03:00').getTime();
    const label = countdown.textContent;
    const update = () => {
        const hours = Math.max(0, Math.ceil((target - Date.now()) / 3600000));
        countdown.textContent = hours ? label + ' · осталось ' + Math.floor(hours / 24) + ' дн. ' + (hours % 24) + ' ч.' : label;
    };
    update();
    setInterval(update, 60000);
}
