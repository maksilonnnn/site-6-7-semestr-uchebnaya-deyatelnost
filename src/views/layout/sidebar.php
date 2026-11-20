<?php
/**
 * Сайдбар по ролям (раздел 7, макеты). Пункт «Уведомления» отсутствует:
 * единственная точка входа — колокольчик (FR-NOTIF-12).
 */
$role = $user['role_code'] ?? null;
$active = $active ?? '';

if ($role === 'teacher'): ?>
    <nav class="nav">
        <div class="nav-label">Преподаватель</div>
        <a href="<?= e(url('teacher/index.php')) ?>" class="nav-item <?= $active === 't-home' ? 'is-active' : '' ?>">Обзор</a>
        <a href="<?= e(url('teacher/lessons.php')) ?>" class="nav-item <?= $active === 't-lessons' ? 'is-active' : '' ?>">Мои уроки</a>
        <a href="<?= e(url('teacher/tests.php')) ?>" class="nav-item <?= $active === 't-tests' ? 'is-active' : '' ?>">Мои тесты</a>
        <a href="<?= e(url('teacher/class.php')) ?>" class="nav-item <?= $active === 't-class' ? 'is-active' : '' ?>">Мой класс</a>
        <a href="<?= e(url('teacher/meetings.php')) ?>" class="nav-item <?= $active === 't-meetings' ? 'is-active' : '' ?>">Встречи</a>
    </nav>
<?php elseif ($role === 'admin'): ?>
    <nav class="nav">
        <div class="nav-label">Администратор</div>
        <a href="<?= e(url('admin/index.php')) ?>" class="nav-item <?= $active === 'a-home' ? 'is-active' : '' ?>">Обзор</a>
        <a href="<?= e(url('admin/users.php')) ?>" class="nav-item <?= $active === 'a-users' ? 'is-active' : '' ?>">Пользователи</a>
        <a href="<?= e(url('admin/materials.php')) ?>" class="nav-item <?= $active === 'a-materials' ? 'is-active' : '' ?>">Все материалы</a>
        <a href="<?= e(url('admin/grades.php')) ?>" class="nav-item <?= $active === 'a-grades' ? 'is-active' : '' ?>">Классы и оценки</a>
        <a href="<?= e(url('admin/classes.php')) ?>" class="nav-item <?= $active === 'a-classes' ? 'is-active' : '' ?>">Классы</a>
        <a href="<?= e(url('admin/meetings.php')) ?>" class="nav-item <?= $active === 'a-meetings' ? 'is-active' : '' ?>">Встречи</a>
        <a href="<?= e(url('admin/settings.php')) ?>" class="nav-item <?= $active === 'a-settings' ? 'is-active' : '' ?>">Настройки</a>
    </nav>
<?php elseif ($role === 'student'): ?>
    <nav class="nav">
        <div class="nav-label">Ученик</div>
        <a href="<?= e(url('dashboard.php')) ?>" class="nav-item <?= $active === 'home' ? 'is-active' : '' ?>">Главная</a>
        <a href="<?= e(url('lessons.php')) ?>" class="nav-item <?= $active === 'lessons' ? 'is-active' : '' ?>">Уроки</a>
        <a href="<?= e(url('tests.php')) ?>" class="nav-item <?= $active === 'tests' ? 'is-active' : '' ?>">Тесты</a>
        <a href="<?= e(url('grades.php')) ?>" class="nav-item <?= $active === 'grades' ? 'is-active' : '' ?>">Мои оценки</a>
        <a href="<?= e(url('class.php')) ?>" class="nav-item <?= $active === 'class' ? 'is-active' : '' ?>">Мой класс</a>
        <a href="<?= e(url('meetings.php')) ?>" class="nav-item <?= $active === 'meetings' ? 'is-active' : '' ?>">Встречи</a>
    </nav>
<?php endif; ?>

<div class="sidebar-course">
    <div class="nav-label">Ваш курс</div>
    <div class="course-card">
        <div class="course-title">Информатика</div>
        <div class="course-meta">10 класс · 6 уроков</div>
        <div class="course-topic">Компьютер и его ПО</div>
    </div>
</div>

<nav class="nav sidebar-bottom">
    <a href="<?= e(url('help.php')) ?>" class="nav-item <?= $active === 'help' ? 'is-active' : '' ?>">Помощь</a>
    <a href="<?= e(url('rules.php')) ?>" class="nav-item <?= $active === 'rules' ? 'is-active' : '' ?>">Правила</a>
    <?php if ($user): ?>
        <form method="post" action="<?= e(url('logout.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <button type="submit" class="nav-item nav-btn">Выйти</button>
        </form>
    <?php endif; ?>
</nav>
