const tablist = document.querySelector('.tabs');
const tabs = Array.from(tablist.querySelectorAll('button'));
const panels = tabs.map((tab) => document.getElementById(tab.dataset.panel));

function select(index) {
    tabs.forEach((tab, position) => {
        const selected = index === position;
        tab.setAttribute('aria-selected', String(selected));
        tab.tabIndex = selected ? 0 : -1;
        panels[position].hidden = !selected;
        panels[position].classList.toggle('is-current', selected);
    });
}

tablist.setAttribute('role', 'tablist');
tabs.forEach((tab, index) => {
    tab.setAttribute('role', 'tab');
    tab.setAttribute('aria-controls', panels[index].id);
    panels[index].setAttribute('role', 'tabpanel');
    panels[index].setAttribute('aria-labelledby', tab.id);
    panels[index].tabIndex = 0;
    tab.addEventListener('click', () => select(index));
    tab.addEventListener('keydown', (event) => {
        const targets = {
            ArrowLeft: (index + tabs.length - 1) % tabs.length,
            ArrowRight: (index + 1) % tabs.length,
            Home: 0,
            End: tabs.length - 1,
        };
        if (!Object.hasOwn(targets, event.key)) return;
        event.preventDefault();
        const next = targets[event.key];
        select(next);
        tabs[next].focus();
    });
});
select(0);
tablist.hidden = false;
