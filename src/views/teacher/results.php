<h1>Результаты тестов</h1>
<p style="color:var(--text-muted)">Попытки учеников <?= !empty($isAdmin) ? 'всех классов' : 'ваших классов' ?>. Баллы теста — автоматически; оценка выставляется вручную в журнале.</p>

<?php if (!$tests): ?>
<div class="card" style="color:var(--text-muted)">Тестов пока нет.</div>
<?php else: ?>
<select onchange="location='<?= e(url('teacher/results.php')) ?>?test_id='+this.value" style="height:42px;border:1px solid var(--line);border-radius:10px;padding:0 12px;min-width:320px;margin-bottom:14px">
    <?php foreach ($tests as $t): ?>
        <option value="<?= (int) $t['root_id'] ?>" <?= (int) $t['root_id'] === $selectedTest ? 'selected' : '' ?>><?= e($testTitles[(int) $t['root_id']] ?? 'Тест') ?></option>
    <?php endforeach; ?>
</select>

<div class="card">
    <?php if (!$results): ?>
        <div style="color:var(--text-muted);padding:16px 0">Пока никто не проходил этот тест.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Ученик</th><th>Версия теста</th><th>Баллы</th><th>Процент</th><th>Статус</th><th>Начата</th><th>Завершена</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($results as $r):
                $percent = $r['max_score'] ? round($r['score'] / $r['max_score'] * 100) : 0;
            ?>
                <tr>
                    <td style="font-weight:600"><?= e($r['last_name'] . ' ' . $r['first_name']) ?></td>
                    <td>v<?= (int) $r['version'] ?></td>
                    <td><strong><?= (int) $r['score'] ?>/<?= (int) $r['max_score'] ?></strong></td>
                    <td><?= $percent ?>%</td>
                    <td>
                        <?php if ($r['status'] === 'finished'): ?><span class="badge badge-success">Завершена</span>
                        <?php elseif ($r['status'] === 'expired'): ?><span class="badge badge-danger">Время вышло</span>
                        <?php else: ?><span class="badge">В процессе</span><?php endif; ?>
                    </td>
                    <td><?= e(fmt_datetime($r['started_at'])) ?></td>
                    <td><?= e(fmt_datetime($r['finished_at'])) ?></td>
                    <td style="white-space:nowrap">
                        <?php if ($r['status'] !== 'in_progress'): ?>
                            <a class="btn btn-ghost btn-sm" href="<?= e(url('result.php?attempt_id=' . (int) $r['id'])) ?>">Открыть</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
