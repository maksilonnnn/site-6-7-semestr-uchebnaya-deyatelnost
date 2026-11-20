<p><a href="<?= e(url('admin/classes.php')) ?>" style="text-decoration:none;color:var(--text-muted);font-size:14px">← Классы</a></p>
<h1><?= $class ? 'Класс: ' . e($class['name']) : 'Новый класс' ?></h1>

<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>

<div class="card" style="max-width:520px">
    <form method="post" data-loading>
        <?= csrf_field() ?>
        <div class="field"><label>Название</label>
            <input name="name" value="<?= e($old['name']) ?>" placeholder="10 А" required></div>
        <div class="field"><label>Учебный год</label>
            <input name="academic_year" value="<?= e($old['academic_year']) ?>" placeholder="2026/2027" required></div>
        <div class="field"><label>Преподаватель</label>
            <select name="teacher_id">
                <option value="">— не назначен —</option>
                <?php foreach ($teachers as $t): ?>
                    <option value="<?= (int) $t['id'] ?>" <?= (int) $old['teacher_id'] === (int) $t['id'] ? 'selected' : '' ?>>
                        <?= e($t['last_name'] . ' ' . $t['first_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select></div>
        <div class="field"><label>Код класса (регистрация по нему)</label>
            <input name="invite_code" value="<?= e($old['invite_code']) ?>" style="font-family:monospace;letter-spacing:.1em" maxlength="8" required>
            <div class="hint">8 символов: заглавная латиница и цифры, без похожих 0/O/1/I</div></div>
        <button type="submit" class="btn btn-primary"><?= $class ? 'Сохранить' : 'Создать класс' ?></button>
    </form>
</div>
