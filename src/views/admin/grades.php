<h1>Классы и оценки</h1>
<p style="color:var(--text-muted)">Журнал любого класса. Администратор может ставить и менять оценки (матрица прав 3.2).</p>

<select onchange="location='<?= e(url('admin/grades.php')) ?>?class_id='+this.value" style="height:42px;border:1px solid var(--line);border-radius:10px;padding:0 12px;margin-bottom:14px">
    <?php foreach ($classes as $c): ?>
        <option value="<?= (int) $c['id'] ?>" <?= $selected && (int) $c['id'] === (int) $selected['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
    <?php endforeach; ?>
</select>

<div class="card">
    <?php if (!$book['rows']): ?>
        <div style="color:var(--text-muted)">В классе нет учеников.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Ученик</th>
                <?php foreach ($book['columns'] as $col): ?><th><?= e($col['title']) ?></th><?php endforeach; ?>
                <th>Средняя</th></tr>
            </thead>
            <tbody>
            <?php foreach ($book['rows'] as $row): ?>
                <tr>
                    <td style="font-weight:600"><?= e($row['student']['last_name'] . ' ' . $row['student']['first_name']) ?></td>
                    <?php foreach ($book['columns'] as $col): $g = $row['grades'][(int) $col['id']] ?? null; ?>
                        <td><?= $g !== null ? '<span class="grade-cell g' . ((int) $g <= 3 ? '3' : ((int) $g === 4 ? '4' : '')) . '">' . (int) $g . '</span>' : '<span style="color:var(--text-muted)">—</span>' ?></td>
                    <?php endforeach; ?>
                    <td><strong><?= $row['average'] !== null ? e(number_format($row['average'], 1, ',', '')) : '—' ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
