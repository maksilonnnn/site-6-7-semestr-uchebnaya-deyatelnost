<p><a href="<?= e(url('teacher/tests.php')) ?>" style="text-decoration:none;color:var(--text-muted);font-size:14px">← Мои тесты</a></p>
<h1><?= $test ? e($test['title']) : 'Новый тест' ?></h1>

<?php if (!$canEdit): ?>
    <div class="alert alert-success">Просмотр теста другого преподавателя. Редактирование недоступно.</div>
<?php endif; ?>

<?php if (!$test): ?>
    <div class="card" style="max-width:640px">
        <p style="color:var(--text-muted)">Шаг 1 из 3: создайте тест, затем добавьте 5–7 вопросов (для контрольного — 20) и опубликуйте.</p>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_test">
            <div class="field"><label>Название теста</label>
                <input name="title" value="<?= e($old['title']) ?>" required>
                <?= isset($errors['title']) ? '<div class="field-error">' . e($errors['title']) . '</div>' : '' ?></div>
            <div class="field"><label>Описание</label>
                <input name="description" value="<?= e($old['description']) ?>" maxlength="500"></div>
            <div class="field"><label>Урок (тест самоконтроля привязан к уроку)</label>
                <select name="lesson_id" required>
                    <option value="">— выберите урок —</option>
                    <?php foreach ($lessons as $l): ?>
                        <option value="<?= (int) $l['id'] ?>" <?= (string) $old['lesson_id'] === (string) $l['id'] ? 'selected' : '' ?>><?= (int) $l['sort_order'] ?>. <?= e($l['title']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($errors['lesson_id'] ?? null): ?>
                    <div class="field-error"><?= e($errors['lesson_id']) ?></div>
                <?php endif; ?>
            </div>
            <button class="btn btn-primary">Создать тест</button>
        </form>
    </div>
<?php else: ?>

<?php if ($errors['question'] ?? null): ?><div class="alert alert-error"><?= e($errors['question']) ?></div><?php endif; ?>

<?php if ($test['locked_at']): ?>
    <div class="alert" style="background:var(--accent-soft);color:var(--ink-800)"><?= e($LOCKED_MESSAGE) ?></div>
<?php endif; ?>

<div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-bottom:12px">
    <?php if ($test['is_published']): ?><span class="badge badge-success">Опубликован</span>
    <?php else: ?><span class="badge badge-muted">Черновик</span><?php endif; ?>
    <span class="badge">Версия <?= (int) $test['version'] ?></span>
    <span class="badge">Вопросов: <?= count($questions) ?></span>
</div>

<?php if ($familyVersions): ?>
<div class="card" style="margin-bottom:16px">
    <h3 style="font-size:15px">Версии семейства</h3>
    <div class="table-wrap"><table>
        <thead><tr><th>Версия</th><th>Статус</th><th>Попыток</th><th>Создана</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($familyVersions as $v): ?>
            <tr>
                <td><?= (int) $v['version'] ?></td>
                <td>
                    <?php if ($v['is_current'] && $v['is_published']): ?><span class="badge badge-success">Актуальная</span>
                    <?php elseif ($v['is_published']): ?><span class="badge">Снята с публикации</span>
                    <?php else: ?><span class="badge badge-muted">Черновик</span><?php endif; ?>
                </td>
                <td><?= (int) $v['attempts_count'] ?></td>
                <td><?= e(fmt_date($v['created_at'])) ?></td>
                <td><a class="btn btn-ghost btn-sm" href="<?= e(url('teacher/test_edit.php?id=' . $v['id'])) ?>"><?= (int) $v['id'] === (int) $test['id'] ? 'текущая страница' : 'открыть' ?></a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php endif; ?>

<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px">
    <?php if ($canEdit && !$test['locked_at']): ?>
        <a class="btn btn-ghost" href="#qform">+ Добавить вопрос</a>
    <?php endif; ?>
    <?php if ($canEdit && $test['is_published'] === 0 && !$test['locked_at']): ?>
        <form method="post" style="display:inline"><?= csrf_field() ?>
            <input type="hidden" name="action" value="publish">
            <button class="btn btn-primary">Опубликовать тест</button>
        </form>
    <?php endif; ?>
    <?php if ($canEdit): ?>
    <form method="post" style="display:inline"><?= csrf_field() ?>
        <input type="hidden" name="action" value="new_version">
        <button class="btn btn-dark" <?= $test['locked_at'] ? '' : 'title="Скопировать вопросы в новый черновик"' ?>>Создать новую версию</button>
    </form>
    <?php endif; ?>
    <a class="btn btn-ghost" href="<?= e(url('teacher/results.php?test_id=' . $test['id'])) ?>">Результаты →</a>
</div>

<h3 style="font-size:16px">Вопросы</h3>
<?php if (!$questions): ?>
<div class="card" style="color:var(--text-muted)">Вопросов пока нет. <?= ($canEdit && !$test['locked_at']) ? 'Добавьте первый вопрос ниже.' : '' ?></div>
<?php else: foreach ($questions as $i => $q): ?>
    <div class="card question">
        <div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start">
            <div style="flex:1">
                <div class="question-title"><?= ($i + 1) . '. ' . e($q['question_text']) ?></div>
                <ol style="padding-left:22px;font-size:14px">
                    <?php foreach ($q['options'] as $opt): ?>
                        <li style="<?= (int) $opt['is_correct'] === 1 ? 'color:var(--success);font-weight:600' : '' ?>">
                            <?= e($opt['option_text']) ?><?= (int) $opt['is_correct'] === 1 ? ' ✓' : '' ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <?php if ($q['explanation']): ?>
                    <div class="explanation">Пояснение: <?= e($q['explanation']) ?></div>
                <?php endif; ?>
            </div>
            <?php if ($canEdit && !$test['locked_at']): ?>
            <div style="display:flex;flex-direction:column;gap:6px">
                <details style="min-width:420px">
                    <summary class="btn btn-ghost btn-sm" style="list-style:none">Изменить</summary>
                    <form method="post" style="margin-top:10px;background:var(--bg-page);padding:14px;border-radius:12px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="edit_question">
                        <input type="hidden" name="question_id" value="<?= (int) $q['id'] ?>">
                        <div class="field"><label>Вопрос</label><textarea name="question_text" rows="2" required><?= e($q['question_text']) ?></textarea></div>
                        <div class="field"><label>Варианты (отметьте верный)</label>
                            <?php foreach ($q['options'] as $oi => $opt): ?>
                                <div style="display:flex;gap:8px;margin-bottom:6px">
                                    <input type="radio" name="correct" value="<?= $oi ?>" style="width:auto;height:auto" <?= (int) $opt['is_correct'] === 1 ? 'checked' : '' ?>>
                                    <input name="options[<?= $oi ?>]" value="<?= e($opt['option_text']) ?>" style="flex:1;height:36px;border:1px solid var(--line);border-radius:8px;padding:0 10px">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="field"><label>Пояснение</label><input name="explanation" value="<?= e($q['explanation'] ?? '') ?>"></div>
                        <button class="btn btn-primary btn-sm">Сохранить вопрос</button>
                    </form>
                </details>
                <form method="post" data-confirm="Удалить вопрос?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_question">
                    <input type="hidden" name="question_id" value="<?= (int) $q['id'] ?>">
                    <button class="btn btn-danger btn-sm">Удалить</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; endif; ?>

<?php if ($canEdit && !$test['locked_at']): ?>
<div class="card" id="qform" style="margin-top:16px">
    <h3 style="font-size:16px">Новый вопрос</h3>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_question">
        <div class="field"><label>Текст вопроса</label>
            <textarea name="question_text" rows="2" required></textarea></div>
        <div class="field"><label>Варианты ответа — 4 шт., отметьте верный</label>
            <?php for ($i = 0; $i < 4; $i++): ?>
                <div style="display:flex;gap:8px;margin-bottom:6px">
                    <input type="radio" name="correct" value="<?= $i ?>" style="width:auto;height:auto" <?= $i === 0 ? 'checked' : '' ?>>
                    <input name="options[<?= $i ?>]" placeholder="Вариант <?= $i + 1 ?>" required style="flex:1;height:36px;border:1px solid var(--line);border-radius:8px;padding:0 10px">
                </div>
            <?php endfor; ?>
        </div>
        <div class="field"><label>Пояснение (показывается после завершения самоконтроля)</label>
            <input name="explanation" maxlength="2000"></div>
        <button class="btn btn-primary">Добавить вопрос</button>
    </form>
</div>
<?php endif; ?>

<?php endif; ?>
