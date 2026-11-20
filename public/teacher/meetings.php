<?php
/** Встречи преподавателя: список, создание, отмена (FR-MEET-1..8). */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_TEACHER);

$classes = teacher_classes((int) $user['id']);
if (!$classes) {
    http_403('За вами не закреплён ни один класс.');
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'cancel') {
        [$ok, $err] = meeting_cancel($user, (int) ($_POST['meeting_id'] ?? 0));
        flash_add($ok ? 'success' : 'error', $ok ? 'Встреча отменена' : $err);
    } else {
        $data = [
            'title' => trim($_POST['title'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'starts_at' => date('Y-m-d H:i:s', strtotime($_POST['starts_at'] ?? '')),
            'duration_minutes' => (int) ($_POST['duration_minutes'] ?? 45),
            'link' => trim($_POST['link'] ?? ''),
        ];
        [$ok, $res] = meeting_create($user, (int) ($_POST['class_id'] ?? 0), $data);
        flash_add($ok ? 'success' : 'error', $ok ? 'Встреча назначена, ученики получили уведомление' : (string) $res);
    }
    redirect('teacher/meetings.php');
}

$byClass = [];
foreach ($classes as $c) {
    $byClass[(int) $c['id']] = meetings_for_class((int) $c['id']);
}

page('teacher/meetings.php', [
    'user' => $user, 'classes' => $classes, 'byClass' => $byClass, 'errors' => $errors,
], ['title' => 'Встречи', 'active' => 't-meetings', 'user' => $user]);
