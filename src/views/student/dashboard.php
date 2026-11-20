<section class="card" style="background:var(--ink-800);color:#fff;padding:32px">
    <h1 style="margin:0">С возвращением, <?= e($user['first_name']) ?>!</h1>
    <p style="color:rgba(255,255,255,.75);margin:6px 0 0">Твой следующий шаг в мире информатики.</p>
</section>

<?php if ($current): ?>
<section class="card" style="margin-top:16px;display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap;align-items:center">
    <div>
        <span class="badge">Тема: Компьютер и его ПО</span>
        <h2 style="margin:10px 0 4px"><?= e($current['title']) ?></h2>
        <div class="lesson-meta">
            <span>Урок <?= (int) $current['sort_order'] ?> из <?= count($lessons) ?></span>
            <span><?= (int) $current['estimated_minutes'] ?> минут на изучение</span>
        </div>
        <p style="color:var(--text-muted);font-size:14px;margin:0"><?= e($current['summary']) ?></p>
    </div>
    <div style="display:flex;flex-direction:column;gap:10px;min-width:200px">
        <span class="badge <?= $current['progress_status'] === 'completed' ? 'badge-success' : ($current['progress_status'] ? 'badge' : 'badge-muted') ?>">
            <?= $current['progress_status'] === 'completed' ? 'Пройден' : ($current['progress_status'] ? 'В процессе' : 'Не начат') ?>
        </span>
        <a class="btn btn-primary" href="<?= e(url('lesson.php?id=' . $current['id'])) ?>">
            <?= $current['progress_status'] ? 'Продолжить урок →' : 'Начать урок →' ?>
        </a>
    </div>
</section>
<?php endif; ?>

<div class="page-grid" style="margin-top:16px">
    <div>
        <section class="card">
            <div style="display:flex;justify-content:space-between;align-items:baseline">
                <h2 style="font-size:20px">Мои уроки</h2>
                <a href="<?= e(url('lessons.php')) ?>" style="font-size:14px;color:var(--ink-800);font-weight:600">Все <?= count($lessons) ?> уроков →</a>
            </div>
            <div style="display:grid;gap:12px">
                <?php foreach (array_slice($lessons, 0, 3) as $l):
                    $q = (int) db_val('SELECT COUNT(*) FROM questions q JOIN tests t ON t.id = q.test_id WHERE t.lesson_id = ? AND t.is_current = 1', [$l['id']]);
                    $status = $l['progress_status'] === 'completed' ? 'badge-success">Пройден' : ($l['progress_status'] ? '">В процессе' : 'badge-muted">Не начат');
                ?>
                <div style="display:flex;justify-content:space-between;gap:14px;align-items:center;border:1px solid var(--line);border-radius:12px;padding:14px 16px">
                    <div>
                        <div style="font-weight:600"><?= e($l['sort_order'] . '. ' . $l['title']) ?></div>
                        <div style="font-size:13px;color:var(--text-muted)"><?= (int) $l['estimated_minutes'] ?> минут · <?= $q ?> вопросов</div>
                    </div>
                    <div style="display:flex;gap:8px;align-items:center">
                        <span class="badge <?= $status ?></span>
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('lesson.php?id=' . $l['id'])) ?>"><?= $l['progress_status'] === 'completed' ? 'Повторить ↗' : 'Открыть →' ?></a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <?php if ($meeting): ?>
        <section class="card" style="background:var(--beige);margin-top:16px">
            <div style="font-size:var(--fs-caption);text-transform:uppercase;letter-spacing:.1em;color:var(--text-muted)">Ближайшая встреча</div>
            <h3 style="margin:8px 0"><?= e($meeting['title']) ?></h3>
            <div style="font-size:14px;color:var(--ink-800)"><?= e(fmt_datetime($meeting['starts_at'])) ?> · <?= (int) $meeting['duration_minutes'] ?> мин</div>
            <a class="btn btn-primary btn-sm" style="margin-top:10px" href="<?= e(url('meetings.php')) ?>">Подробнее о встрече ↗</a>
        </section>
        <?php endif; ?>
    </div>

    <aside style="display:grid;gap:16px;align-content:start">
        <section class="card">
            <div style="font-size:var(--fs-caption);text-transform:uppercase;letter-spacing:.1em;color:var(--text-muted)">Твой прогресс</div>
            <div style="font-family:var(--font-head);font-weight:700;font-size:28px;margin:6px 0"><?= $started ?> из <?= count($lessons) ?> уроков начато</div>
            <div class="progress-bar"><div style="width:<?= count($lessons) ? round($done / count($lessons) * 100) : 0 ?>%"></div></div>
            <div style="font-size:13px;color:var(--text-muted);margin-top:8px">Пройдено полностью: <?= $done ?></div>
        </section>
        <section class="card">
            <div style="font-size:var(--fs-caption);text-transform:uppercase;letter-spacing:.1em;color:var(--text-muted)">Мои оценки</div>
            <?php if (!$grades): ?>
                <div style="color:var(--text-muted);font-size:14px;margin-top:8px">Пока нет оценок</div>
            <?php else: foreach ($grades as $g): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--line)">
                    <div>
                        <div style="font-size:14px;font-weight:600"><?= e($g['test_title'] ?? $g['topic_title'] ?? 'Тема') ?></div>
                        <div style="font-size:12px;color:var(--text-muted)">ТЕСТ · <?= e(fmt_date($g['graded_at'])) ?></div>
                    </div>
                    <span class="grade-cell g<?= (int) $g['value'] ?>"><?= (int) $g['value'] ?></span>
                </div>
            <?php endforeach; endif; ?>
            <div style="margin-top:10px;font-size:14px">Средняя по теме: <strong><?= $avg !== null ? e(number_format($avg, 1, ',', '')) : '—' ?></strong></div>
            <a href="<?= e(url('grades.php')) ?>" style="display:inline-block;margin-top:8px;font-size:14px;font-weight:600">Весь журнал →</a>
        </section>
    </aside>
</div>
