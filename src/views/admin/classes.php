<h1>Классы</h1>
<p style="color:var(--text-muted)">Коды классов используются при регистрации учеников. Перегенерация кода делает старый недействительным.</p>

<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Класс</th><th>Учебный год</th><th>Преподаватель</th><th>Учеников</th><th>Код</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($classes as $c): ?>
                <tr>
                    <td style="font-weight:600"><?= e($c['name']) ?></td>
                    <td><?= e($c['academic_year']) ?></td>
                    <td>
                        <?= e($c['teacher_name'] ?? '— не назначен —') ?>
                        <form method="post" style="display:flex;gap:6px;margin-top:6px">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="reassign">
                            <input type="hidden" name="class_id" value="<?= (int) $c['id'] ?>">
                            <select name="teacher_id" style="height:32px;border:1px solid var(--line);border-radius:8px;font-size:13px">
                                <?php foreach ($teachers as $t): ?>
                                    <option value="<?= (int) $t['id'] ?>" <?= (int) $c['teacher_id'] === (int) $t['id'] ? 'selected' : '' ?>>
                                        <?= e($t['last_name'] . ' ' . $t['first_name']) ?><?= (int) $t['is_blocked'] ? ' (заблокирован)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-ghost btn-sm">Назначить</button>
                        </form>
                    </td>
                    <td><?= (int) $c['students'] ?></td>
                    <td><code style="background:var(--accent-soft);padding:4px 10px;border-radius:8px;letter-spacing:.1em"><?= e($c['invite_code']) ?></code></td>
                    <td>
                        <form method="post" data-confirm="Перегенерировать код? Старый код перестанет действовать.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="regenerate_code">
                            <input type="hidden" name="class_id" value="<?= (int) $c['id'] ?>">
                            <button class="btn btn-ghost btn-sm">Новый код</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div style="margin-top:12px"><a class="btn btn-primary" href="<?= e(url('admin/class_edit.php')) ?>">+ Создать класс</a></div>
</div>
