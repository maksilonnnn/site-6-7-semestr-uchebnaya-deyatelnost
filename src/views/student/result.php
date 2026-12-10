<h1>Результат теста</h1>
<div class="card" style="display:flex;gap:24px;align-items:center;flex-wrap:wrap;margin-bottom:16px">
    <div class="result-score"><?= (int) $attempt['score'] ?><span style="color:var(--text-muted);font-size:24px">/<?= (int) $attempt['max_score'] ?></span></div>
    <div>
        <div style="font-weight:600"><?= e($test['title']) ?></div>
        <div style="font-size:14px;color:var(--text-muted);margin-top:4px">
            <?= $percent ?>% · завершён <?= e(fmt_datetime($attempt['finished_at'])) ?>
            <?= $attempt['status'] === 'expired' ? ' · время вышло, оценка по сохранённым ответам' : '' ?>
        </div>
    </div>
    <span class="badge <?= $percent >= 80 ? 'badge-success' : ($percent >= 50 ? 'badge' : 'badge-danger') ?>">
        <?= $percent >= 80 ? 'Отличный результат' : ($percent >= 50 ? 'Хороший результат' : 'Стоит повторить') ?>
    </span>
</div>

<?php foreach ($questions as $i => $q): ?>
<div class="card question">
    <div class="question-title"><?= ($i + 1) . '. ' . e($q['question_text']) ?></div>
    <?php foreach ($q['options'] as $opt):
        $isGiven = (int) $q['given_option_id'] === (int) $opt['id'];
        $isCorrect = (int) $opt['is_correct'] === 1;
        // подсветка: правильные — зелёным, неправильные — красным (FR-TEST-7)
        $cls = $isCorrect ? ' is-correct' : ($isGiven ? ' is-wrong' : '');
    ?>
        <div class="option<?= $cls ?>" style="cursor:default">
            <span><?= e($opt['option_text']) ?></span>
            <?php if ($isCorrect): ?><span style="margin-left:auto;color:var(--success);font-weight:700">✓ верно</span><?php endif; ?>
            <?php if ($isGiven && !$isCorrect): ?><span style="margin-left:auto;color:var(--danger);font-weight:700">ваш выбор</span><?php endif; ?>
        </div>
    <?php endforeach; ?>
    <?php if (!empty($q['explanation'])): ?>
        <div class="explanation"><strong>Пояснение:</strong> <?= e($q['explanation']) ?></div>
    <?php endif; ?>
</div>
<?php endforeach; ?>

<div style="display:flex;gap:12px;margin-top:16px">
    <a class="btn btn-primary" href="<?= e(url('test.php?id=' . $test['id'])) ?>">Пройти снова</a>
    <a class="btn btn-ghost" href="<?= e(url('tests.php')) ?>">К списку тестов</a>
</div>
