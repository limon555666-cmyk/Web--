<div class="wrap inner">
    <?php page_heading('Как забронировать тур', 'От выбора маршрута до подтверждения — четыре шага.'); ?>
    <ol class="journey-guide">
        <li class="panel">
            <span class="guide-icon" aria-hidden="true">⌖</span>
            <div><h2>Выберите, куда поехать</h2>
            <p>Подберите тур по стране, сезону и бюджету. В карточке есть программа, фотографии и даты.</p>
            <a href="<?= e(url('catalog')) ?>">Открыть каталог ↗</a></div>
        </li>
        <li class="panel">
            <span class="guide-icon" aria-hidden="true">▤</span>
            <div><h2>Посмотрите даты и оставьте заявку</h2>
            <p>Выберите выезд со свободными местами. Войдите в аккаунт, укажите количество участников и отправьте заявку.</p>
            <a href="<?= e(url('calendar')) ?>">Посмотреть календарь ↗</a></div>
        </li>
        <li class="panel">
            <span class="guide-icon" aria-hidden="true">✓</span>
            <div><h2>Дождитесь подтверждения</h2>
            <p>Менеджер рассмотрит заявку. Проверяйте статус во вкладке «Мои заявки».</p>
            <?php if (!$current || $current['role'] === 'tourist'): ?><a href="<?= e(url($current ? 'account' : 'login')) ?>">Личный кабинет ↗</a><?php endif; ?></div>
        </li>
        <li class="panel">
            <span class="guide-icon" aria-hidden="true">₽</span>
            <div><h2>Отметьте учебную оплату</h2>
            <p>После подтверждения выберите карту или СБП. Сайт сохранит учебную отметку без списания денег.</p></div>
        </li>
    </ol>
    <section class="panel booking-faq" aria-labelledby="faq-title">
        <h2 id="faq-title">Частые вопросы</h2>
        <details><summary>Где посмотреть, сколько мест осталось?</summary><p>Откройте карточку тура. Количество свободных мест указано рядом с датой выезда.</p></details>
        <details><summary>Как отменить заявку?</summary><p>Откройте «Мои заявки» и выберите «Отменить заявку». Если учебная оплата уже отмечена, состояние меняет менеджер.</p></details>
        <details><summary>Можно ли искать поездки по сезону?</summary><p>Да. Выберите зиму, весну, лето или осень в каталоге либо перейдите к нужному месяцу календаря.</p></details>
    </section>
</div>
