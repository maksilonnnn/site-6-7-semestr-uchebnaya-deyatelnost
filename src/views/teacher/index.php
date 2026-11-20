<h1>Мой класс
    <?php if (count($classes) > 1): ?>
        <select onchange="location='<?= e(url('teacher/index.php')) ?>?class_id='+this.value" style="height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px">
            <?php foreach ($classes as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === (int) $selected['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    <?php else: ?>
        <span class="badge"><?= e($selected['name']) ?></span>
    <?php endif; ?>
</h1>
<p style="color:var(--text-muted)">Компьютер и его ПО · следите за результатами каждого ученика.</p>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px">
    <div class="card">
        <div style="font-size:32px;font-family:var(--font-head);font-weight:700"><?= count($students) ?></div>
        <div style="font-size:14px;color:var(--text-muted)">учеников в классе</div>
        <a href="<?= e(url('teacher/class.php?class_id=' . $selected['id'])) ?>" style="font-size:14px;font-weight:600">Состав класса →</a>
    </div>
    <div class="card">
        <div style="font-size:32px;font-family:var(--font-head);font-weight:700"><?= $avg !== null ? e(number_format($avg, 1, ',', '')) : '—' ?></div>
        <div style="font-size:14px;color:var(--text-muted)">средняя оценка по теме</div>
        <div style="font-size:12px;color:var(--text-muted)">по выставленным оценкам</div>
    </div>
    <div class="card">
        <div style="font-size:32px;font-family:var(--font-head);font-weight:700"><?= $lastTest ? "$passed из " . count($students) : '—' ?></div>
        <div style="font-size:14px;color:var(--text-muted)">прошли последний тест</div>
        <?php if ($lastTest && $passed < count($students)): ?>
            <div style="font-size:12px;color:var(--text-muted)"><?= count($students) - $passed ?> ещё не проходили</div>
        <?php endif; ?>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:16px">
    <div class="card">
        <h3 style="font-size:16px">Последние изменения</h3>
        <?php if (!$recent): ?>
            <div style="color:var(--text-muted);font-size:14px">Оценок пока нет.</div>
        <?php else: foreach ($recent as $r): ?>
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--line);font-size:14px">
                <div>
                    <strong><?= e($r['student']) ?></strong> — оценка <?= (int) $r['value'] ?>
                    <div style="color:var(--text-muted);font-size:12px"><?= e($r['test_title'] ?? 'За тему') ?> · <?= e(fmt_human_datetime($r['graded_at'])) ?></div>
                </div>
                <span class="grade-cell g<?= (int) $r['value'] ?>"><?= (int) $r['value'] ?></span>
            </div>
        <?php endforeach; endif; ?>
    </div>
    <div class="card">
        <h3 style="font-size:16px">Быстрые действия</h3>
        <div style="display:grid;gap:10px;margin-top:10px">
            <a class="btn btn-primary" href="<?= e(url('teacher/lesson_edit.php')) ?>">+ Создать урок</a>
            <a class="btn btn-dark" href="<?= e(url('teacher/test_edit.php')) ?>">+ Создать тест</a>
            <a class="btn btn-ghost" href="<?= e(url('teacher/meetings.php')) ?>">Назначить встречу</a>
        </div>
    </div>
</div>
