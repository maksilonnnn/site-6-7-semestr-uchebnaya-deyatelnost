<h1>Пользователи</h1>
<p style="color:var(--text-muted)">Управляйте аккаунтами, ролями и доступом. Скомпрометированного администратора средствами системы отключить нельзя — принятое ограничение 3.4.</p>

<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>

<form method="get" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px">
    <input name="q" value="<?= e($search) ?>" placeholder="Поиск по имени или email" style="height:42px;border:1px solid var(--line);border-radius:10px;padding:0 14px;flex:1;min-width:220px">
    <select name="role" style="height:42px;border:1px solid var(--line);border-radius:10px;padding:0 10px">
        <option value="">Все роли</option>
        <option value="student" <?= $roleFilter === 'student' ? 'selected' : '' ?>>Учащийся</option>
        <option value="teacher" <?= $roleFilter === 'teacher' ? 'selected' : '' ?>>Преподаватель</option>
        <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Администратор</option>
    </select>
    <select name="status" style="height:42px;border:1px solid var(--line);border-radius:10px;padding:0 10px">
        <option value="">Все статусы</option>
        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Активен</option>
        <option value="blocked" <?= $statusFilter === 'blocked' ? 'selected' : '' ?>>Заблокирован</option>
    </select>
    <button class="btn btn-primary">Найти</button>
    <a class="btn btn-dark" href="<?= e(url('admin/user_edit.php')) ?>">+ Добавить пользователя</a>
</form>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Пользователь</th><th>Роль</th><th>Класс</th><th>Статус</th><th>Добавлен</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>
                        <div style="font-weight:600"><?= e($u['last_name'] . ' ' . $u['first_name']) ?></div>
                        <div style="font-size:12px;color:var(--text-muted)"><?= e($u['email']) ?></div>
                    </td>
                    <td>
                        <span class="badge" style="<?= $u['role_code'] === 'admin' ? 'background:#E4E1F5;color:#4A3F8F' : '' ?>">
                            <?= e($u['role_title']) ?>
                        </span>
                    </td>
                    <td><?= e($u['class_name'] ?? '—') ?></td>
                    <td>
                        <?php if ((int) $u['is_blocked'] === 1): ?><span class="badge badge-danger">Заблокирован</span>
                        <?php else: ?><span class="badge badge-success">Активен</span><?php endif; ?>
                        <?php if ($u['deleted_at']): ?><span class="badge badge-muted">Удалён</span><?php endif; ?>
                    </td>
                    <td><?= e(fmt_date($u['created_at'])) ?></td>
                    <td>
                        <div style="display:flex;gap:6px">
                            <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/user_edit.php?id=' . $u['id'])) ?>">Открыть</a>
                            <?php if (!$u['deleted_at'] && (int) $u['id'] !== (int) $user['id']): ?>
                                <?php if ($u['is_blocked']): ?>
                                    <form method="post"><?= csrf_field() ?>
                                        <input type="hidden" name="action" value="unblock">
                                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                        <button class="btn btn-ghost btn-sm">Разблокировать</button>
                                    </form>
                                <?php elseif ($u['role_code'] !== 'admin'): ?>
                                    <form method="post" data-confirm="Заблокировать пользователя? Он не сможет войти.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="block">
                                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                        <button class="btn btn-danger btn-sm">Заблокировать</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px">
        <span style="font-size:13px;color:var(--text-muted)">Показаны <?= count($users) ?> из <?= (int) $total ?></span>
        <div class="pagination">
            <?php for ($i = 1; $i <= min($pages, 10); $i++): ?>
                <a class="<?= $i === $page ? 'current' : '' ?>" href="?q=<?= e($search) ?>&role=<?= e($roleFilter) ?>&status=<?= e($statusFilter) ?>&p=<?= $i ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
    </div>
</div>
