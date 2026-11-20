<h1>Уроки</h1>
<p style="color:var(--text-muted)">Курс «Компьютер и его ПО» · 10 класс · <?= count($lessons) ?> уроков</p>

<div style="display:grid;gap:14px">
    <?php foreach ($lessons as $l):
        $status = $l['progress_status'];
        $badge = $status === 'completed'
            ? '<span class="badge badge-success">Пройден</span>'
            : ($status ? '<span class="badge">В процессе</span>' : '<span class="badge badge-muted">Не начат</span>');
    ?>
    <div class="card" style="display:flex;justify-content:space-between;gap:16px;align-items:center;flex-wrap:wrap">
        <div style="display:flex;gap:16px;align-items:flex-start;min-width:260px">
            <div style="font-family:var(--font-head);font-weight:700;font-size:22px;color:var(--text-muted)"><?= str_pad((string) $l['sort_order'], 2, '0', STR_PAD_LEFT) ?></div>
            <div>
                <div style="font-weight:600"><?= e($l['title']) ?></div>
                <div style="font-size:14px;color:var(--text-muted);margin-top:2px"><?= e($l['summary']) ?></div>
                <div style="font-size:13px;color:var(--text-muted);margin-top:6px">
                    <?= (int) $l['estimated_minutes'] ?> минут<?= $l['questions'] ? ' · ' . $l['questions'] . ' вопросов' : '' ?>
                </div>
            </div>
        </div>
        <div style="display:flex;gap:10px;align-items:center">
            <?= $badge ?>
            <a class="btn <?= $status ? 'btn-ghost' : 'btn-primary' ?> btn-sm" href="<?= e(url('lesson.php?id=' . $l['id'])) ?>">
                <?= $status === 'completed' ? 'Повторить материал ↗' : ($status ? 'Продолжить →' : 'Открыть урок →') ?>
            </a>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (!$lessons): ?>
        <div class="card" style="color:var(--text-muted)">Уроки ещё не опубликованы.</div>
    <?php endif; ?>
</div>
