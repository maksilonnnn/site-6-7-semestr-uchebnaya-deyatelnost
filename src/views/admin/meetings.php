<h1>Все встречи</h1>
<p style="color:var(--text-muted)">Встречи всех классов и преподавателей.</p>

<div class="card">
    <?php if (!$meetings): ?>
        <div style="color:var(--text-muted)">Встреч ещё нет.</div>
    <?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Название</th><th>Класс</th><th>Преподаватель</th><th>Дата</th><th>Статус</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($meetings as $m): ?>
            <tr>
                <td style="font-weight:600"><?= e($m['title']) ?></td>
                <td><?= e($m['class_name']) ?></td>
                <td><?= e($m['teacher_name']) ?></td>
                <td><?= e(fmt_datetime($m['starts_at'])) ?></td>
                <td>
                    <?php if ($m['status'] === 'cancelled'): ?><span class="badge badge-danger">Отменена</span>
                    <?php elseif ($m['starts_at'] >= now()): ?><span class="badge badge-success">Запланирована</span>
                    <?php else: ?><span class="badge badge-muted">Завершена</span><?php endif; ?>
                </td>
                <td>
                    <?php if ($m['status'] === 'scheduled'): ?>
                    <form method="post" data-confirm="Отменить встречу?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="meeting_id" value="<?= (int) $m['id'] ?>">
                        <button class="btn btn-danger btn-sm">Отменить</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
