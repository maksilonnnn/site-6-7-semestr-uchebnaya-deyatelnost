<section class="card" style="background:var(--ink-800);color:#fff;padding:40px;margin-bottom:20px">
    <div style="max-width:720px">
        <span class="badge" style="margin-bottom:12px">Учебный курс</span>
        <h1 style="font-size:var(--fs-h1)">Учиться получается</h1>
        <p style="color:rgba(255,255,255,.8)">«Опора» — учебная информационная система по теме школьного курса
            информатики «Компьютер и его ПО» для 10 класса: теория, тесты для самоконтроля,
            оценки и прогресс в одном месте.</p>
        <div style="display:flex;gap:12px;margin-top:20px">
            <a class="btn btn-primary" href="<?= e(url('register.php')) ?>">Зарегистрироваться</a>
            <a class="btn btn-ghost" href="<?= e(url('login.php')) ?>" style="color:#fff;border-color:rgba(255,255,255,.4)">Войти</a>
        </div>
    </div>
</section>

<h2>Что внутри</h2>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;margin:16px 0 24px">
    <div class="card"><h3>Теория по главе 2</h3><p style="color:var(--text-muted);font-size:14px">6 уроков по учебнику Босовой: от архитектуры компьютера до файловых систем.</p></div>
    <div class="card"><h3>Тесты самоконтроля</h3><p style="color:var(--text-muted);font-size:14px">5–7 вопросов к каждому уроку с разбором ответов и повторным прохождением.</p></div>
    <div class="card"><h3>Журнал и прогресс</h3><p style="color:var(--text-muted);font-size:14px">Оценки выставляет преподаватель; прогресс уроков всегда под рукой.</p></div>
    <div class="card"><h3>Встречи онлайн</h3><p style="color:var(--text-muted);font-size:14px">Преподаватель назначает встречи со ссылкой на МТС Линк — без лишних переписок.</p></div>
</div>

<div class="card">
    <h3>Как начать</h3>
    <ol style="padding-left:22px;color:var(--ink-800);font-size:14px">
        <li>Получите код класса у преподавателя или администратора.</li>
        <li><a href="<?= e(url('register.php')) ?>">Зарегистрируйтесь</a> по фамилии, имени, email и коду класса.</li>
        <li>Откройте первый урок «Архитектура компьютера» и пройдите тест.</li>
    </ol>
</div>
