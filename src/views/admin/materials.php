<h1>Все материалы</h1>
<p style="color:var(--text-muted)">Администратор видит и редактирует всё: уроки, тесты, результаты. Вопросы теста, который уже проходили, — только для чтения (FR-ADMIN-8).</p>

<h3 style="font-size:16px;margin-top:18px">Уроки</h3>
<div class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>№</th><th>Название</th><th>Автор</th><th>Статус</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($lessons as $l): ?>
            <tr>
                <td><?= (int) $l['sort_order'] ?></td>
                <td style="font-weight:600"><?= e($l['title']) ?></td>
                <td><?= e($l['author_name']) ?></td>
                <td><span class="badge <?= $l['is_published'] ? 'badge-success' : 'badge-muted' ?>"><?= $l['is_published'] ? 'Опубликован' : 'Черновик' ?></span></td>
                <td style="white-space:nowrap">
                    <a class="btn btn-ghost btn-sm" href="<?= e(url('teacher/lesson_edit.php?id=' . $l['id'])) ?>">Открыть</a>
                    <form method="post" style="display:inline" action="<?= e(url('teacher/lessons.php')) ?>"
                          data-confirm="Удалить урок «<?= e($l['title']) ?>»? Он исчезнет из курса учеников; история попыток и оценок сохранится.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_lesson">
                        <input type="hidden" name="lesson_id" value="<?= (int) $l['id'] ?>">
                        <button class="btn btn-danger btn-sm">Удалить</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>

<h3 style="font-size:16px;margin-top:20px">Тесты</h3>
<div class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>Тест</th><th>Тип</th><th>Версия</th><th>Вопросов</th><th>Автор</th><th>Статус</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($tests as $t): ?>
            <tr>
                <td style="font-weight:600"><?= e($t['title']) ?><?= $t['lesson_id'] ? '<div style="font-size:12px;color:var(--text-muted)">к уроку «' . e($t['lesson_title']) . '»</div>' : '' ?></td>
                <td><span class="badge"><?= $t['kind'] === 'control' ? 'Контрольный' : 'Самоконтроль' ?></span></td>
                <td>v<?= (int) $t['version'] ?></td>
                <td><?= (int) $t['questions'] ?></td>
                <td><?= e($t['author_name']) ?></td>
                <td>
                    <?php if ($t['is_published']): ?><span class="badge badge-success">Опубликован</span>
                    <?php else: ?><span class="badge badge-muted">Черновик</span><?php endif; ?>
                </td>
                <td style="white-space:nowrap">
                    <a class="btn btn-ghost btn-sm" href="<?= e(url('teacher/test_edit.php?id=' . $t['id'])) ?>">Открыть</a>
                    <a class="btn btn-ghost btn-sm" href="<?= e(url('teacher/results.php?test_id=' . $t['id'])) ?>">Результаты</a>
                    <form method="post" style="display:inline" action="<?= e(url('teacher/tests.php')) ?>"
                          data-confirm="Удалить тест «<?= e($t['title']) ?>»? Он исчезнет из списков и у учеников; история попыток и оценок сохранится.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_test">
                        <input type="hidden" name="test_id" value="<?= (int) $t['id'] ?>">
                        <button class="btn btn-danger btn-sm">Удалить</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
