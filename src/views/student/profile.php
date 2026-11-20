<div class="page-grid">
    <div>
        <h1>Профиль</h1>
        <div class="card">
            <div style="display:grid;grid-template-columns:160px 1fr;gap:8px 16px;font-size:15px">
                <span style="color:var(--text-muted)">ФИО</span>
                <span style="font-weight:600"><?= e(trim($user['last_name'] . ' ' . $user['first_name'] . ' ' . ($user['middle_name'] ?? ''))) ?></span>
                <span style="color:var(--text-muted)">Email</span>
                <span><?= e($user['email']) ?></span>
                <span style="color:var(--text-muted)">Роль</span>
                <span><?= e($user['role_title']) ?></span>
                <?php if ($user['role_code'] === ROLE_STUDENT && $user['class_id']): ?>
                    <span style="color:var(--text-muted)">Класс</span>
                    <span><?= e($user['class_name']) ?></span>
                <?php elseif ($user['role_code'] === ROLE_TEACHER): ?>
                    <span style="color:var(--text-muted)">Классы</span>
                    <span><?= $classes ? e(implode(', ', array_column($classes, 'name'))) : '—' ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="card" style="margin-top:16px">
            <h3 style="font-size:16px">Смена пароля</h3>
            <?php foreach ($errors as $er): ?><div class="field-error"><?= e($er) ?></div><?php endforeach; ?>
            <form method="post" data-loading>
                <?= csrf_field() ?>
                <div class="field"><label>Текущий пароль</label>
                    <input type="password" name="current_password" required></div>
                <div class="field"><label>Новый пароль</label>
                    <input type="password" name="new_password" required>
                    <div class="hint">8–72 байта, буква, цифра и спецсимвол</div></div>
                <div class="field"><label>Повторите новый пароль</label>
                    <input type="password" name="confirm_password" required></div>
                <button type="submit" class="btn btn-primary">Изменить пароль</button>
            </form>
        </div>
    </div>

    <aside>
        <div class="card">
            <h3 style="font-size:16px">Результаты контрольных тестов</h3>
            <div style="font-size:13px;color:var(--text-muted);margin-bottom:10px">Появятся после прохождения контрольного теста (6-й семестр).</div>
            <?php if (!$controlResults): ?>
                <div style="color:var(--text-muted);font-size:14px">Пока нет результатов.</div>
            <?php else: foreach ($controlResults as $r): ?>
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--line);font-size:14px">
                    <div>
                        <div style="font-weight:600"><?= e($r['title']) ?></div>
                        <div style="color:var(--text-muted);font-size:12px"><?= e(fmt_date($r['finished_at'])) ?></div>
                    </div>
                    <span class="grade-cell"><?= (int) $r['score'] ?>/<?= (int) $r['max_score'] ?></span>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </aside>
</div>
