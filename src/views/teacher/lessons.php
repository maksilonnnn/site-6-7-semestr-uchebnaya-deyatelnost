<div style="display:flex;justify-content:space-between;align-items:center">
    <h1>Мои уроки</h1>
    <a class="btn btn-primary" href="<?= e(url('teacher/lesson_edit.php')) ?>">+ Создать урок</a>
</div>
<p style="color:var(--text-muted)">Уроки общие для курса: редактировать и удалять может автор или администратор, остальные преподаватели видят для чтения. Удаление мягкое: история попыток и оценок сохраняется.</p>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>№</th><th>Название</th><th>Автор</th><th>Статус</th><th>Время</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($lessons as $l): $mine = (int) $l['created_by'] === (int) $user['id']; ?>
                <tr>
                    <td><?= (int) $l['sort_order'] ?></td>
                    <td style="font-weight:600"><?= e($l['title']) ?></td>
                    <td><?= e($l['author_name']) ?><?= $mine ? ' (вы)' : '' ?></td>
                    <td><span class="badge <?= $l['is_published'] ? 'badge-success' : 'badge-muted' ?>"><?= $l['is_published'] ? 'Опубликован' : 'Черновик' ?></span></td>
                    <td><?= (int) $l['estimated_minutes'] ?> мин</td>
                    <td style="white-space:nowrap">
                        <?php if (can_edit_material($user, (string) $l['created_by'])): ?>
                            <a class="btn btn-ghost btn-sm" href="<?= e(url('teacher/lesson_edit.php?id=' . $l['id'])) ?>">Редактировать</a>
                        <?php else: ?>
                            <a class="btn btn-ghost btn-sm" href="<?= e(url('lesson.php?id=' . $l['id'])) ?>">Просмотр</a>
                        <?php endif; ?>
                        <?php if (can_edit_material($user, (string) $l['created_by'])): ?>
                            <form method="post" style="display:inline" action="<?= e(url('teacher/lessons.php')) ?>"
                                  data-confirm="Удалить урок «<?= e($l['title']) ?>»? Он исчезнет из курса учеников; история попыток и оценок сохранится.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_lesson">
                                <input type="hidden" name="lesson_id" value="<?= (int) $l['id'] ?>">
                                <button class="btn btn-danger btn-sm">Удалить</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
