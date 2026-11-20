<h1>Назначение контрольного теста</h1>
<p style="color:var(--text-muted)">Дата и дедлайн задаются для каждого класса. Без назначения тест не стартует (P2).</p>

<?php if (!$control): ?>
<div class="card" style="color:var(--text-muted)">Контрольный тест ещё не создан и не опубликован.</div>
<?php else: ?>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>

<div class="card" style="max-width:560px">
    <h3 style="font-size:15px"><?= e($control['title']) ?></h3>
    <form method="post">
        <?= csrf_field() ?>
        <div class="field"><label>Класс</label>
            <select name="class_id" required>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="field"><label>Дата и время теста</label>
            <input type="datetime-local" name="scheduled_at" required></div>
        <div class="field"><label>Дедлайн (не позже)</label>
            <input type="datetime-local" name="deadline_at">
            <div class="hint">Если не задан — лимит 40 минут от старта попытки</div></div>
        <button class="btn btn-primary">Назначить / обновить</button>
    </form>
</div>

<?php if ($assignments): ?>
<div class="card" style="margin-top:16px">
    <div class="table-wrap"><table>
        <thead><tr><th>Класс</th><th>Дата теста</th><th>Дедлайн</th></tr></thead>
        <tbody>
        <?php foreach ($assignments as $a): ?>
            <tr>
                <td style="font-weight:600"><?= e($a['class_name']) ?></td>
                <td><?= e(fmt_datetime($a['scheduled_at'])) ?></td>
                <td><?= e(fmt_datetime($a['deadline_at'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php endif; ?>
<?php endif; ?>
