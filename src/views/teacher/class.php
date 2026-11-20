<h1>Мой класс
    <?php if (count($classes) > 1): ?>
        <select onchange="location='<?= e(url('teacher/class.php')) ?>?class_id='+this.value" style="height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px">
            <?php foreach ($classes as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === (int) $selected['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    <?php else: ?>
        <span class="badge"><?= e($selected['name']) ?></span>
    <?php endif; ?>
</h1>
<p style="color:var(--text-muted)">Нажмите на оценку, чтобы изменить или удалить её. Оценка за тест привязана к семейству версий.</p>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Ученик</th>
                    <?php foreach ($book['columns'] as $col): ?>
                        <th><?= e($col['title']) ?></th>
                    <?php endforeach; ?>
                    <th>Средняя по теме</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($book['rows'] as $row):
                    $st = $row['student'];
                ?>
                <tr>
                    <td style="font-weight:600">
                        <?= e($st['last_name'] . ' ' . $st['first_name']) ?>
                        <?php if ((int) $st['is_blocked'] === 1): ?><span class="badge badge-danger">заблокирован</span><?php endif; ?>
                    </td>
                    <?php foreach ($book['columns'] as $col):
                        $g = $row['grades'][(int) $col['id']] ?? null;
                        // grades.test_id хранит корень семейства (первую версию)
                        $gradeId = db_val('SELECT id FROM grades WHERE student_id = ? AND test_id = ?', [(int) $st['id'], (int) $col['id']]);
                    ?>
                        <td <?php if ($g !== null): ?>
                                class="grade-cell-wrap" style="cursor:pointer" data-grade-student="<?= (int) $st['id'] ?>"
                                data-grade-test="<?= (int) $col['id'] ?>" data-grade-value="<?= (int) $g ?>" data-grade-id="<?= (int) $gradeId ?>"
                            <?php endif; ?>>
                            <?php if ($g !== null): ?>
                                <button type="button" class="grade-cell g<?= $g <= 2 ? '3' : ($g === 3 ? '3' : ($g === 4 ? '4' : '')) ?>"><?= (int) $g ?></button>
                            <?php else: ?>
                                <button type="button" class="grade-cell grade-cell-wrap" style="background:var(--bg-page);color:var(--text-muted)"
                                        data-grade-student="<?= (int) $st['id'] ?>" data-grade-test="<?= (int) $col['id'] ?>">·</button>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td><strong><?= $row['average'] !== null ? e(number_format($row['average'], 1, ',', '')) : '—' ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div style="font-size:13px;color:var(--text-muted);margin-top:10px">Показаны <?= count($book['rows']) ?> из <?= count($book['rows']) ?> учеников</div>
</div>
<script src="<?= e(asset('js/grades.js')) ?>"></script>
