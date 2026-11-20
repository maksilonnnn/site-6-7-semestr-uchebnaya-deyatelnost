<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Опора') ?> — <?= e(setting('site_name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/auth.css')) ?>">
</head>
<body class="app">
    <header class="topbar" style="position:relative">
        <div class="topbar-breadcrumb">
            <span class="crumb-current"><?= e(setting('site_name')) ?></span>
        </div>
        <div class="topbar-right">
            <a class="btn btn-ghost btn-sm" href="<?= e(url('rules.php')) ?>">Правила</a>
            <a class="btn btn-primary" href="<?= e(url('login.php')) ?>">Войти</a>
            <a class="btn btn-dark" href="<?= e(url('register.php')) ?>">Зарегистрироваться</a>
        </div>
    </header>
    <main class="content">
        <?= $content ?? '' ?>
    </main>
    <footer class="content" style="padding-top:0">
        <div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
            <span style="color:var(--text-muted);font-size:14px">© <?= e(setting('site_name')) ?> · <?= e(setting('academic_year')) ?></span>
            <span style="color:var(--text-muted);font-size:14px">Информатика · 10 класс · «Компьютер и его ПО»</span>
        </div>
    </footer>
</body>
</html>
