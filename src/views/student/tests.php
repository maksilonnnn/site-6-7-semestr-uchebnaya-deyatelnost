<h1>Тесты</h1>
<p style="color:var(--text-muted)">Самоконтроль по каждому уроку — можно проходить повторно.</p>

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
