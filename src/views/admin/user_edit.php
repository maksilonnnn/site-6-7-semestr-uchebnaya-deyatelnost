<p><a href="<?= e(url('admin/users.php')) ?>" style="text-decoration:none;color:var(--text-muted);font-size:14px">← Пользователи</a></p>
<h1><?= $target ? e($target['last_name'] . ' ' . $target['first_name']) : 'Новый пользователь' ?></h1>

<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>

<?php if ($target): ?>
<div style="display:flex;gap:10px;align-items:center;margin-bottom:14px">
    <span class="badge <?= (int) $target['is_blocked'] ? 'badge-danger' : 'badge-success' ?>"><?= (int) $target['is_blocked'] ? 'Заблокирован' : 'Аккаунт активен' ?></span>
    <span class="badge"><?= e($target['role_title'] ?? '') ?></span>
    <?php if ($target['deleted_at']): ?><span class="badge badge-muted">Удалён</span><?php endif; ?>
</div>
<?php endif; ?>

<div class="card" style="max-width:640px">
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 16px">
            <div class="field"><label>Фамилия</label><input name="last_name" value="<?= e($old['last_name']) ?>" required></div>
            <div class="field"><label>Имя</label><input name="first_name" value="<?= e($old['first_name']) ?>" required></div>
        </div>
        <div class="field"><label>Отчество</label><input name="middle_name" value="<?= e($old['middle_name']) ?>"></div>
        <div class="field"><label>Email <?= $isOtherAdmin ? '(менять нельзя: другой администратор)' : '' ?></label>
            <input type="email" name="email" value="<?= e($old['email']) ?>" <?= $isOtherAdmin ? 'readonly style="background:var(--bg-page)"' : 'required' ?>></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 16px">
            <div class="field"><label>Роль</label>
                <select name="role" <?= $isOtherAdmin ? 'disabled' : '' ?>>
                    <?php foreach (['student' => 'Ученик', 'teacher' => 'Преподаватель', 'admin' => 'Администратор'] as $code => $t): ?>
                        <option value="<?= $code ?>" <?= $old['role'] === $code ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($isOtherAdmin): ?><input type="hidden" name="role" value="admin"><div class="hint">Роль другого администратора изменить нельзя</div><?php endif; ?>
            </div>
            <div class="field"><label>Класс (для ученика)</label>
                <select name="class_id">
                    <option value="">— без класса —</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (int) $old['class_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> (<?= e($c['academic_year']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <div class="hint">Переход в ученика выполняется вместе с классом</div>
            </div>
        </div>
        <?php if (!$target): ?>
        <div class="field"><label>Пароль</label>
            <input type="password" name="password" required>
            <div class="hint">8–72 байта, буква, цифра и спецсимвол</div></div>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary"><?= $target ? 'Сохранить' : 'Создать пользователя' ?></button>
    </form>
</div>

<?php if ($target && !$isOtherAdmin): ?>
<div class="card" style="max-width:640px;margin-top:16px">
    <h3 style="font-size:16px">Задать новый пароль</h3>
    <form method="post" style="display:flex;gap:10px;align-items:flex-end">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="set_password">
        <div class="field" style="flex:1;margin:0"><label>Новый пароль</label>
            <input type="password" name="new_password" required></div>
        <button class="btn btn-dark">Сменить пароль</button>
    </form>
</div>
<?php endif; ?>
