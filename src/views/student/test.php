<h1><?= e($test['title']) ?></h1>
<div class="lesson-meta" style="margin-bottom:16px">
    <span><?= count($questions) ?> вопросов</span>
    <?php if ($preview): ?><span class="badge">Предпросмотр</span><?php endif; ?>
    <?php if ($test['time_limit_minutes']): ?><span>Лимит: <?= (int) $test['time_limit_minutes'] ?> минут</span><?php endif; ?>
    <?php if ($test['kind'] === 'control'): ?><span class="badge badge-danger">Контрольный · без подсветки</span><?php endif; ?>
    <span id="test-timer" class="timer" <?= $test['time_limit_minutes'] ? '' : 'hidden' ?>></span>
</div>

<?php if ($preview): ?>
    <div class="alert alert-success">Просмотр теста преподавателем. Правильные ответы отмечены галочкой, попытка не создаётся.</div>

    <?php foreach ($questions as $i => $q): ?>
    <div class="card question">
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
    <?php endforeach; ?>

    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px">
        <a class="btn btn-ghost" href="<?= e(url('teacher/tests.php')) ?>">← Мои тесты</a>
        <?php if ($test['lesson_id']): ?>
            <a class="btn btn-ghost" href="<?= e(url('lesson.php?id=' . $test['lesson_id'])) ?>">К уроку →</a>
        <?php endif; ?>
        <?php if (can_edit_material($user, (string) $test['created_by'])): ?>
            <a class="btn btn-primary" href="<?= e(url('teacher/test_edit.php?id=' . $test['id'])) ?>">Редактировать тест</a>
        <?php endif; ?>
    </div>
<?php elseif ($blockers): ?>
    <div class="card">
        <?php foreach ($blockers as $b): ?><p style="color:var(--danger);margin:4px 0"><?= e($b) ?></p><?php endforeach; ?>
        <a class="btn btn-ghost" href="<?= e(url('tests.php')) ?>">← К списку тестов</a>
    </div>
<?php else: ?>
    <div id="test-error" class="alert alert-error" hidden></div>

    <form id="test-form" method="post" data-test-id="<?= (int) $test['id'] ?>"
          data-attempt-id="<?= $attempt && $attempt['status'] === 'in_progress' ? (int) $attempt['id'] : '' ?>"
          <?= ($test['time_limit_minutes'] && $attempt && $attempt['status'] === 'in_progress' && $attempt['deadline_at']) ? 'data-time-left="' . max(0, strtotime($attempt['deadline_at']) - time()) . '"' : '' ?>>
        <?php foreach ($questions as $i => $q): ?>
        <div class="card question">
            <div class="question-title"><?= ($i + 1) . '. ' . e($q['question_text']) ?></div>
            <?php foreach ($q['options'] as $opt): ?>
                <label class="option<?= isset($saved[$q['id']]) && (int) $saved[$q['id']] === (int) $opt['id'] ? ' is-chosen' : '' ?>">
                    <input type="radio" name="q_<?= (int) $q['id'] ?>" value="<?= (int) $opt['id'] ?>"
                        <?= isset($saved[$q['id']]) && (int) $saved[$q['id']] === (int) $opt['id'] ? 'checked' : '' ?>>
                    <span><?= e($opt['option_text']) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary">Завершить и проверить</button>
        <span style="font-size:13px;color:var(--text-muted)">Проверка выполняется на сервере. Правильные ответы появятся после завершения<?php if ($test['kind'] === 'control'): ?> не появятся<?php endif; ?>.</span>
    </form>
    <script src="<?= e(asset('js/test.js')) ?>"></script>
<?php endif; ?>
