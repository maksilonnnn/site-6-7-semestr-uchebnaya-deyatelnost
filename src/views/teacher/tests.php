<div style="display:flex;justify-content:space-between;align-items:center">
    <h1>Мои тесты</h1>
    <a class="btn btn-primary" href="<?= e(url('teacher/test_edit.php')) ?>">+ Создать тест</a>
</div>
<p style="color:var(--text-muted)">Тесты общие для курса. После первой попытки учеников вопросы фиксируются — тест остаётся доступным для прохождения, а правки вносятся только новой версией (кнопка «Создать новую версию»).</p>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Тест</th><th>Тип</th><th>Версии</th><th>Вопросов</th><th>Попыток</th><th>Статус</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): $latest = $r['latest']; ?>
                <tr>
                    <td style="font-weight:600">
                        <?= e($r['root']['title']) ?>
                        <?php if ($r['root']['lesson_id']): ?>
                            <div style="font-size:12px;color:var(--text-muted)">к уроку «<?= e($r['root']['lesson_title']) ?>»</div>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge"><?= $r['root']['kind'] === 'control' ? 'Контрольный' : 'Самоконтроль' ?></span></td>
                    <td><?= $r['versions'] ?></td>
                    <td><?= (int) $r['questions'] ?></td>
                    <td><?= (int) $r['attempts'] ?></td>
                    <td>
                        <?php if ($latest['is_published']): ?>
                            <span class="badge badge-success">Опубликован</span>
                        <?php else: ?>
                            <span class="badge badge-muted">Черновик</span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap">
                        <?php if ($r['mine']): ?>
                            <a class="btn btn-ghost btn-sm" href="<?= e(url('teacher/test_edit.php?id=' . $latest['id'])) ?>">Вопросы</a>
                            <form method="post" style="display:inline" action="<?= e(url('teacher/tests.php')) ?>"
                                  data-confirm="Удалить тест «<?= e($r['root']['title']) ?>»? Он исчезнет из списков и у учеников; история попыток и оценок сохранится.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_test">
                                <input type="hidden" name="test_id" value="<?= (int) $r['root']['id'] ?>">
                                <button class="btn btn-danger btn-sm">Удалить</button>
                            </form>
                        <?php endif; ?>
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('test.php?id=' . $latest['id'])) ?>">Просмотр</a>
                        <?php if (!$r['mine']): ?>
                            <div style="font-size:12px;color:var(--text-muted);margin-top:4px">автор — другой преподаватель</div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
