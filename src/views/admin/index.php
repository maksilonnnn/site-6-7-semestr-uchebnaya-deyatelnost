<h1>Управление</h1>
<p style="color:var(--text-muted)">Аккаунты, роли и доступ к платформе.</p>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px">
    <div class="card">
        <div style="font-size:32px;font-family:var(--font-head);font-weight:700"><?= (int) $stats['users'] ?></div>
        <div style="font-size:14px;color:var(--text-muted)">всего пользователей · <?= (int) $stats['admins'] ?> администратора</div>
    </div>
    <div class="card">
        <div style="font-size:32px;font-family:var(--font-head);font-weight:700"><?= (int) $stats['students'] ?></div>
        <div style="font-size:14px;color:var(--text-muted)">учащихся · <?= (int) $stats['classes'] ?> учебных классов</div>
    </div>
    <div class="card">
        <div style="font-size:32px;font-family:var(--font-head);font-weight:700"><?= (int) $stats['teachers'] ?></div>
        <div style="font-size:14px;color:var(--text-muted)">преподавателей</div>
    </div>
    <div class="card">
        <div style="font-size:32px;font-family:var(--font-head);font-weight:700;color:var(--danger)"><?= (int) $stats['blocked'] ?></div>
        <div style="font-size:14px;color:var(--text-muted)">заблокированы</div>
    </div>
    <div class="card">
        <div style="font-size:32px;font-family:var(--font-head);font-weight:700"><?= (int) $stats['lessons'] ?> / <?= (int) $stats['tests'] ?></div>
        <div style="font-size:14px;color:var(--text-muted)">уроков / тестов</div>
    </div>
</div>

<div class="card" style="margin-top:16px;background:var(--ink-800);color:#fff">
    <h2 style="color:#fff;font-size:20px">Полный доступ к платформе</h2>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-top:14px">
        <div><div class="badge">01</div><div style="font-weight:600;margin-top:6px">Учебные материалы</div><div style="font-size:13px;color:rgba(255,255,255,.7)">Все уроки, тесты и вопросы</div></div>
        <div><div class="badge">02</div><div style="font-weight:600;margin-top:6px">Классы и оценки</div><div style="font-size:13px;color:rgba(255,255,255,.7)">Журнал, встречи и результаты</div></div>
        <div><div class="badge">03</div><div style="font-weight:600;margin-top:6px">Пользователи</div><div style="font-size:13px;color:rgba(255,255,255,.7)">Роли, редактирование и блокировка</div></div>
    </div>
</div>
