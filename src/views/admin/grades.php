<h1>Классы и оценки</h1>

<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px">
    <select onchange="location='<?= e(url('admin/grades.php')) ?>?class_id='+this.value+'&topic_id=<?= (int) $topicId ?>'"
            style="height:42px;border:1px solid var(--line);border-radius:10px;padding:0 12px">
        <?php foreach ($classes as $c): ?>
            <option value="<?= (int) $c['id'] ?>"
                <?= $selected && (int) $c['id'] === (int) $selected['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (count($topics) > 1): ?>
        <select onchange="location='<?= e(url('admin/grades.php')) ?>?class_id=<?= (int) ($selected['id'] ?? 0) ?>&topic_id='+this.value"
                style="height:42px;border:1px solid var(--line);border-radius:10px;padding:0 12px">
            <?php foreach ($topics as $t): ?>
                <option value="<?= (int) $t['id'] ?>" <?= (int) $t['id'] === $topicId ? 'selected' : '' ?>><?= e($t['title']) ?></option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>
</div>
<p style="color:var(--text-muted)">Нажмите на оценку (или на прочерк), чтобы выбрать новую. Изменения вступят в силу только после нажатия «Подтвердить» внизу журнала.</p>

<div class="card">
    <?php if (!$book['rows']): ?>
        <div style="color:var(--text-muted)">В классе нет учеников.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Ученик</th>
                <?php foreach ($book['columns'] as $col): ?><th><?= e($col['title']) ?></th><?php endforeach; ?>
                <th>Средняя по теме</th></tr>
            </thead>
            <tbody>
            <?php foreach ($book['rows'] as $row): $st = $row['student']; ?>
                <tr>
                    <td style="font-weight:600">
                        <?= e($st['last_name'] . ' ' . $st['first_name']) ?>
                        <?php if ((int) $st['is_blocked'] === 1): ?><span class="badge badge-danger">заблокирован</span><?php endif; ?>
                    </td>
                    <?php foreach ($book['columns'] as $col):
                        $g = $row['grades'][(int) $col['id']] ?? null;
                        // grades.test_id хранит корень семейства (первую версию)
                        $gradeId = (int) db_val('SELECT id FROM grades WHERE student_id = ? AND test_id = ?', [(int) $st['id'], (int) $col['id']]);
                    ?>
                        <td class="grade-cell-wrap" data-grade-student="<?= (int) $st['id'] ?>"
                            data-grade-test="<?= (int) $col['id'] ?>" data-grade-value="<?= $g !== null ? (int) $g : '' ?>"
                            data-grade-id="<?= $gradeId ?>">
                            <?php if ($g !== null): ?>
                                <button type="button" class="grade-cell g<?= $g <= 3 ? '3' : ($g === 4 ? '4' : '') ?>"><?= (int) $g ?></button>
                            <?php else: ?>
                                <button type="button" class="grade-cell grade-cell-empty">—</button>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td><strong><?= $row['average'] !== null ? e(number_format($row['average'], 1, ',', '')) : '—' ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="grade-actions" id="grade-actions" hidden>
        <span class="grade-actions-info" id="grade-actions-info"></span>
        <button type="button" class="btn btn-ghost" data-grade-cancel>Отмена</button>
        <button type="button" class="btn btn-primary" data-grade-confirm>Подтвердить</button>
    </div>
    <?php endif; ?>
</div>
<script src="<?= e(asset('js/grades.js')) ?>"></script>
