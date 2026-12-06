<div class="page-grid">
    <div>
        <p><a href="<?= e(url('lessons.php')) ?>" style="text-decoration:none;color:var(--text-muted);font-size:14px">← Все уроки</a></p>
        <h1><?= e($lesson['title']) ?></h1>
        <div class="lesson-meta">
            <span>Урок <?= (int) $lesson['sort_order'] ?> из <?= (int) $total ?></span>
            <span><?= (int) $lesson['estimated_minutes'] ?> минут</span>
            <span><?= e($lesson['author_name']) ?></span>
            <?php if ($preview): ?>
                <span class="badge">Просмотр</span>
            <?php elseif ($progress): ?>
                <span class="badge <?= $progress['status'] === 'completed' ? 'badge-success' : '' ?>"><?= $progress['status'] === 'completed' ? 'Пройден' : 'В процессе' ?></span>
            <?php else: ?>
                <span class="badge badge-muted">Не начат</span>
            <?php endif; ?>
        </div>

        <?php if (!$preview && !$progress): ?>
        <form method="post" style="margin:12px 0" data-loading>
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-dark">▶ Начать урок</button>
        </form>
        <?php endif; ?>

        <article class="card theory">
            <h2 style="font-size:18px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.08em">Теория</h2>
            <?= markdown_to_html($lesson['content_md']) ?>
        </article>

        <div style="display:flex;justify-content:space-between;margin-top:16px;align-items:center">
            <?php if ($prev): ?>
                <a class="btn btn-ghost" href="<?= e(url('lesson.php?id=' . $prev['id'])) ?>">← <?= e($prev['title']) ?></a>
            <?php else: ?><span></span><?php endif; ?>
            <?php if ($test): ?>
                <a class="btn btn-primary" href="<?= e(url('test.php?id=' . $test['id'])) ?>">Перейти к тесту →</a>
            <?php elseif ($next): ?>
                <a class="btn btn-primary" href="<?= e(url('lesson.php?id=' . $next['id'])) ?>">Следующий урок →</a>
            <?php endif; ?>
        </div>
    </div>

    <aside style="display:grid;gap:16px;align-content:start">
        <section class="card">
            <h3 style="font-size:16px">Компьютер и его ПО</h3>
            <div style="font-size:13px;color:var(--text-muted);margin-bottom:12px"><?= (int) $total ?> уроков · 10 класс</div>
            <?php if (!$preview): ?>
            <div class="progress-bar" style="margin-bottom:12px"><div style="width:<?= $total ? round(count(array_filter($all, fn($l) => $l['progress_status'] === 'completed')) / $total * 100) : 0 ?>%"></div></div>
            <?php endif; ?>
            <?php foreach ($all as $l): ?>
                <div style="display:flex;gap:10px;align-items:center;padding:7px 0;border-bottom:1px solid var(--line);font-size:14px">
                    <?php if ($l['progress_status'] === 'completed'): ?>
                        <span style="color:var(--success);font-weight:700">✓</span>
                    <?php else: ?>
                        <span style="color:var(--text-muted)"><?= str_pad((string) $l['sort_order'], 2, '0', STR_PAD_LEFT) ?></span>
                    <?php endif; ?>
                    <a href="<?= e(url('lesson.php?id=' . $l['id'])) ?>" style="text-decoration:none;<?= (int) $l['id'] === (int) $lesson['id'] ? 'font-weight:700' : '' ?>">
                        <?= e($l['title']) ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </section>

        <?php if ($test): ?>
        <section class="card" style="background:var(--beige)">
            <h3 style="font-size:18px">Проверь, что запомнил</h3>
            <div style="font-size:14px;color:var(--text-muted);margin:6px 0">
                <?= (int) db_val('SELECT COUNT(*) FROM questions WHERE test_id = ?', [$test['id']]) ?> вопросов · один верный ответ
            </div>
            <div style="font-size:14px;color:var(--text-muted);margin-bottom:12px"><?= $preview ? 'Просмотр теста без прохождения.' : 'Можно проходить повторно. После завершения увидишь разбор ответов.' ?></div>
            <a class="btn btn-dark" style="width:100%" href="<?= e(url('test.php?id=' . $test['id'])) ?>"><?= $preview ? 'Открыть тест →' : 'Начать самопроверку →' ?></a>
        </section>
        <?php endif; ?>
    </aside>
</div>
