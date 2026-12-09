<div class="wrap inner">
    <?php page_heading('Источники фотографий', 'Открытые фотографии Wikimedia Commons и авторские данные. Иллюстрации маршрутов отмечены в галереях.'); ?>
    <div class="panel booking-faq">
        <?php foreach (photo_library() as $key => $album):
            $photos = array_filter($album, static fn(array $photo): bool => !empty($photo['source']));
            if (!$photos) continue;
        ?>
            <details>
                <summary><?= e(TOUR_IMAGES[$key] ?? $key) ?></summary>
                <ul><?php foreach ($photos as $photo): ?><li>
                    <a href="<?= e($photo['source']) ?>"><?= e($photo['label']) ?></a> · <?= e($photo['author'] ?: 'Wikimedia Commons') ?> ·
                    <?php if ($photo['license_url'] !== ''): ?><a href="<?= e($photo['license_url']) ?>"><?= e($photo['license']) ?></a><?php else: ?><?= e($photo['license']) ?><?php endif; ?>
                </li><?php endforeach; ?></ul>
            </details>
        <?php endforeach; ?>
    </div>
</div>
