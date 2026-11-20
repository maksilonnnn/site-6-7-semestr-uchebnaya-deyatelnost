<h1>Настройки</h1>
<p style="color:var(--text-muted)">Учебный год, название сайта, доступность регистрации и модулей.</p>

<div class="card" style="max-width:520px">
    <form method="post" data-loading>
        <?= csrf_field() ?>
        <div class="field"><label>Учебный год</label>
            <input name="academic_year" value="<?= e(setting('academic_year')) ?>" placeholder="2026/2027" required></div>
        <div class="field"><label>Название сайта</label>
            <input name="site_name" value="<?= e(setting('site_name')) ?>" required></div>
        <div class="field" style="display:flex;gap:10px;align-items:center">
            <input type="checkbox" id="reg" name="registration_open" style="width:auto;height:auto" <?= setting_bool('registration_open') ? 'checked' : '' ?>>
            <label for="reg" style="margin:0;font-weight:400">Регистрация открыта</label>
        </div>
        <div class="field" style="display:flex;gap:10px;align-items:center">
            <input type="checkbox" id="notif" name="notifications_enabled" style="width:auto;height:auto" <?= setting_bool('notifications_enabled') ? 'checked' : '' ?>>
            <label for="notif" style="margin:0;font-weight:400">Уведомления включены (P1; колокольчик виден всем ролям)</label>
        </div>
        <button type="submit" class="btn btn-primary">Сохранить настройки</button>
    </form>
</div>
