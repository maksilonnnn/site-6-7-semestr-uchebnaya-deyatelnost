<h1>Тесты</h1>
<p style="color:var(--text-muted)">Самоконтроль по каждому уроку — можно проходить повторно. Контрольный тест — одна попытка.</p>

<div style="display:grid;gap:14px">
    <?php foreach ($tests as $row):
        $t = $row['test'];
        $a = $row['attempt'];
    ?>
    <div class="card" style="display:flex;justify-content:space-between;gap:16px;align-items:center;flex-wrap:wrap">
        <div>
            <div style="font-weight:600"><?= e($t['title']) ?></div>
            <div style="font-size:13px;color:var(--text-muted);margin-top:4px">
                Урок <?= (int) $row['lesson']['sort_order'] ?> · <?= (int) $row['questions'] ?> вопросов
                <?php if ($a && $a['status'] !== 'in_progress'): ?>
                    · последняя попытка: <?= (int) $a['score'] ?> из <?= (int) $a['max_score'] ?> (<?= e(fmt_date($a['finished_at'])) ?>)
                <?php elseif ($a && $a['status'] === 'in_progress'): ?>
                    · попытка в процессе
                <?php else: ?>
                    · ещё не проходили
                <?php endif; ?>
                <?php if ($t['locked_at']): ?> · тест содержит <?= (int) db_val('SELECT COALESCE(MAX(version),1) FROM tests WHERE id = ? OR family_id = ?', [$t['id'], $t['id']]) ?>-ю версию<?php endif; ?>
            </div>
        </div>
        <div style="display:flex;gap:10px;align-items:center">
            <?php if ($a && $a['status'] === 'in_progress'): ?>
                <span class="badge">Попытка начата</span>
            <?php elseif ($a && $a['status'] === 'finished'): ?>
                <span class="grade-cell g<?= $a['score'] >= $a['max_score'] * 0.8 ? '' : '4' ?>"><?= (int) $a['score'] ?>/<?= (int) $a['max_score'] ?></span>
            <?php endif; ?>
            <a class="btn <?= $a && $a['status'] === 'in_progress' ? 'btn-dark' : 'btn-primary' ?> btn-sm" href="<?= e(url('test.php?id=' . $t['id'])) ?>">
                <?= $a && $a['status'] === 'in_progress' ? 'Продолжить →' : ($a ? 'Пройти снова →' : 'Пройти тест →') ?>
            </a>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php if ($control): ?>
<h2 style="margin-top:28px;font-size:20px">Контрольный тест <span class="badge badge-muted">6-й семестр</span></h2>
<div class="card">
    <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:center">
        <div>
            <div style="font-weight:600"><?= e($control['title']) ?></div>
            <div style="font-size:13px;color:var(--text-muted);margin-top:4px">
                <?= (int) db_val('SELECT COUNT(*) FROM questions WHERE test_id = ?', [$control['id']]) ?> вопросов ·
                <?= (int) $control['time_limit_minutes'] ?> минут · 1 попытка · правильные ответы не показываются
            </div>
            <?php if ($controlAssignment): ?>
                <div style="font-size:13px;color:var(--text-muted);margin-top:4px">
                    Назначен: <?= e(fmt_datetime($controlAssignment['scheduled_at'])) ?> — <?= e(fmt_datetime($controlAssignment['deadline_at'])) ?>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($controlDone): ?>
            <span class="badge badge-success">Пройден</span>
        <?php elseif ($controlAssignment): ?>
            <a class="btn btn-dark" href="<?= e(url('test.php?id=' . $control['id'])) ?>">Открыть →</a>
        <?php else: ?>
            <span class="badge badge-muted">Ещё не назначен</span>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
