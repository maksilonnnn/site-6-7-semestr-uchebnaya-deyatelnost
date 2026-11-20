<?php
/** Обзор администратора (FR-HOME-4): сводка по пользователям, классам, материалам. */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_ADMIN);

$stats = [
    'users'     => (int) db_val('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL'),
    'students'  => (int) db_val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code = 'student' AND u.deleted_at IS NULL"),
    'teachers'  => (int) db_val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code = 'teacher' AND u.deleted_at IS NULL"),
    'admins'    => (int) db_val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code = 'admin' AND u.deleted_at IS NULL"),
    'blocked'   => (int) db_val('SELECT COUNT(*) FROM users WHERE is_blocked = 1 AND deleted_at IS NULL'),
    'classes'   => (int) db_val('SELECT COUNT(*) FROM classes'),
    'lessons'   => (int) db_val('SELECT COUNT(*) FROM lessons WHERE deleted_at IS NULL'),
    'tests'     => (int) db_val('SELECT COUNT(*) FROM tests WHERE deleted_at IS NULL'),
];

page('admin/index.php', ['user' => $user, 'stats' => $stats],
    ['title' => 'Обзор', 'active' => 'a-home', 'user' => $user]);
