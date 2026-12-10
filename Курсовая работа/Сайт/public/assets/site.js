const formatRubles = new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 0 });
const calmMotion = matchMedia('(prefers-reduced-motion: reduce)');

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
    greeting.textContent = greeting.dataset.name ? salutation + ', ' + greeting.dataset.name + '!' : salutation + '!';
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

for (const hero of document.querySelectorAll('[data-hero]')) {
    const control = hero.querySelector('[data-hero-controls]');
    if (!control) continue;

    const scenes = [...hero.querySelectorAll('[data-hero-scene]')];
    const buttons = [...hero.querySelectorAll('[data-hero-select]')];
    const pause = hero.querySelector('[data-hero-pause]');
    let active = 0;
    let request = 0;
    let paused = false;
    let timer;

    async function show(index) {
        const scene = scenes[index];
        const revision = ++request;
        if (scene.dataset.src && !scene.hasAttribute('src')) scene.src = scene.dataset.src;
        try {
            await scene.decode();
        } catch {
            return;
        }
        if (revision !== request) return;
        scenes[active].classList.remove('is-current');
        buttons[active].setAttribute('aria-pressed', 'false');
        active = index;
        scene.classList.add('is-current');
        buttons[active].setAttribute('aria-pressed', 'true');
    }

    function schedule() {
        clearTimeout(timer);
        pause.hidden = calmMotion.matches;
        if (paused || calmMotion.matches || document.hidden) return;
        timer = setTimeout(async () => {
            if (!hero.matches(':hover, :focus-within')) await show((active + 1) % scenes.length);
            schedule();
        }, 8000);
    }

    for (const [index, button] of buttons.entries()) {
        button.addEventListener('click', () => {
            show(index);
            schedule();
        });
    }
    pause.addEventListener('click', () => {
        paused = !paused;
        pause.textContent = paused ? '▶' : 'Ⅱ';
        pause.setAttribute('aria-label', paused ? 'Возобновить смену фона' : 'Приостановить смену фона');
        schedule();
    });
    calmMotion.addEventListener('change', schedule);
    document.addEventListener('visibilitychange', schedule);
    control.hidden = false;
    schedule();
}

for (const form of document.querySelectorAll('[data-catalog-filters]')) {
    const { zone, country, place, max } = form.elements;
    const budget = form.querySelector('[data-budget]');
    const flight = form.querySelector('[data-filter-flight]');
    const filterToggle = form.querySelector('[data-filter-toggle]');
    const extraFilters = document.getElementById(filterToggle.getAttribute('aria-controls'));
    const narrowCatalog = matchMedia('(max-width: 41rem)');
    const icons = {zone:'✈',country:'⌖',place:'⌖',kind:'🎒',season:'☀',date:'▦',max:'🧳',sort:'✈'};
    let motion;
    let filtersExpanded = Array.from(extraFilters.querySelectorAll('input, select')).some(field => field.value !== '');

    function showFilters() {
        filterToggle.hidden = !narrowCatalog.matches;
        extraFilters.hidden = narrowCatalog.matches && !filtersExpanded;
        filterToggle.setAttribute('aria-expanded', String(!extraFilters.hidden));
        filterToggle.textContent = filtersExpanded ? 'Свернуть фильтры' : 'Все фильтры';
    }

    filterToggle.addEventListener('click', () => {
        filtersExpanded = !filtersExpanded;
        showFilters();
    });
    narrowCatalog.addEventListener('change', showFilters);
    showFilters();

    function limitChoices(select, visible) {
        for (const option of select.options) {
            option.hidden = Boolean(option.value && !visible(option));
            option.disabled = option.hidden;
        }
        if (select.selectedOptions[0]?.disabled) select.value = '';
    }

    function updatePlaces() {
        limitChoices(country, option => !zone.value || option.dataset.zone === zone.value);
        limitChoices(place, option => (!zone.value || option.dataset.zone === zone.value)
            && (!country.value || option.dataset.country === country.value));
    }

    function animate(origin, icon) {
        if (calmMotion.matches || !icon) return;
        const rect = origin.getBoundingClientRect();
        const container = form.getBoundingClientRect();
        flight.style.left = rect.left - container.left + rect.width * .55 + 'px';
        flight.style.top = rect.top - container.top + 'px';
        flight.textContent = icon;
        motion?.cancel();
        motion = flight.animate([
            {opacity:0,transform:'translate(0, .35rem) rotate(-5deg)'},
            {opacity:1,transform:'translate(.55rem, -.6rem) rotate(-12deg)',offset:.33},
            {opacity:0,transform:'translate(2.45rem, -1.6rem) rotate(-17deg)'}
        ], {duration:420,easing:'ease-out'});
    }

    form.addEventListener('change', event => {
        if (event.target === zone || event.target === country) updatePlaces();
        animate(event.target, icons[event.target.name]);
    });
    budget.addEventListener('click', () => {
        max.value = budget.dataset.budget;
        animate(budget, '🧳');
    });
    budget.hidden = false;
    updatePlaces();
}

for (const gallery of document.querySelectorAll('[data-gallery]')) {
    const control = gallery.querySelector('[data-gallery-controls]');
    if (!control) continue;
    const photos = [...gallery.querySelectorAll('[data-gallery-slide]')];
    const buttons = [...control.querySelectorAll('[data-gallery-select]')];
    let active = 0;
    photos.slice(1).forEach(photo => { photo.hidden = true; });
    for (const [index, button] of buttons.entries()) {
        button.addEventListener('click', () => {
            if (active === index) return;
            photos[active].hidden = true;
            photos[active].classList.remove('gallery-arrival');
            buttons[active].setAttribute('aria-pressed', 'false');
            active = index;
            photos[active].hidden = false;
            photos[active].classList.add('gallery-arrival');
            button.setAttribute('aria-pressed', 'true');
        });
    }
    control.hidden = false;
}

for (const line of document.querySelectorAll('[data-status-line]')) {
    const button = line.querySelector('[data-status-pause]');
    if (!button) continue;
    const update = () => {
        line.classList.toggle('is-moving', !calmMotion.matches);
        button.hidden = calmMotion.matches;
    };
    button.addEventListener('click', () => {
        const paused = line.classList.toggle('is-paused');
        button.textContent = paused ? 'Продолжить' : 'Пауза';
    });
    calmMotion.addEventListener('change', update);
    update();
}

for (const toggle of document.querySelectorAll('[data-show-passwords]')) {
    const passwords = toggle.form.querySelectorAll('input[type="password"]');
    toggle.addEventListener('change', () => {
        for (const input of passwords) input.type = toggle.checked ? 'text' : 'password';
    });
    toggle.closest('[data-password-control]').hidden = false;
}
