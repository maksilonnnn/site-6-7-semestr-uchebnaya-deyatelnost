<p><a href="<?= e(url('teacher/lessons.php')) ?>" style="text-decoration:none;color:var(--text-muted);font-size:14px">← Мои уроки</a></p>
<h1><?= $lesson ? 'Редактирование: ' . e($lesson['title']) : 'Новый урок' ?></h1>

<?php if ($errors): ?><div class="alert alert-error">Исправьте ошибки формы.</div><?php endif; ?>

<form method="post" data-loading>
    <?= csrf_field() ?>
    <div class="field">
        <label>Название</label>
        <input name="title" value="<?= e($old['title']) ?>" required>
        <?= isset($errors['title']) ? '<div class="field-error">' . e($errors['title']) . '</div>' : '' ?>
    </div>
    <div class="field">
        <label>Краткое описание</label>
        <input name="summary" value="<?= e($old['summary']) ?>" maxlength="300">
        <?= isset($errors['summary']) ? '<div class="field-error">' . e($errors['summary']) . '</div>' : '' ?>
    </div>
    <div class="field">
        <label>Теория (Markdown: ## заголовки, списки, таблицы, **жирный**)</label>
        <textarea name="content_md" rows="18" style="font-family:Consolas,monospace;font-size:14px"><?= e($old['content_md']) ?></textarea>
        <?= isset($errors['content_md']) ? '<div class="field-error">' . e($errors['content_md']) . '</div>' : '' ?>
    </div>
    <div style="display:flex;gap:16px">
        <div class="field" style="flex:1">
            <label>Время изучения (минут, 1–180)</label>
            <input type="number" name="estimated_minutes" min="1" max="180" value="<?= e($old['estimated_minutes']) ?>">
            <?= isset($errors['estimated_minutes']) ? '<div class="field-error">' . e($errors['estimated_minutes']) . '</div>' : '' ?>
        </div>
        <div class="field" style="flex:1">
            <label>Порядок (1–999)</label>
            <input type="number" name="sort_order" min="1" max="999" value="<?= e($old['sort_order']) ?>">
            <?= isset($errors['sort_order']) ? '<div class="field-error">' . e($errors['sort_order']) . '</div>' : '' ?>
        </div>
    </div>
    <div class="field" style="display:flex;gap:10px;align-items:center">
        <input type="checkbox" id="publish" name="publish" value="1" style="width:auto;height:auto"
            <?= ($lesson && (int) $lesson['is_published'] === 1) || !$lesson ? 'checked' : '' ?>>
        <label for="publish" style="margin:0;font-weight:400">Опубликован (снятие с публикации скроет урок у учеников)</label>
    </div>
    <div style="display:flex;gap:12px">
        <button type="submit" class="btn btn-primary">Сохранить</button>
        <?php if ($lesson): ?><a class="btn btn-ghost" href="<?= e(url('lesson.php?id=' . $lesson['id'])) ?>" target="_blank">Просмотр как ученик ↗</a><?php endif; ?>
    </div>
</form>
