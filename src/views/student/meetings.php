<h1>Встречи</h1>
<p style="color:var(--text-muted)">Онлайн-встречи класса. Ссылки открываются во внешнем сервисе (МТС Линк и другие).</p>

<h3 style="font-size:16px;margin-top:18px">Предстоящие</h3>
<?php if (!$meetings['upcoming']): ?>
<div class="card" style="color:var(--text-muted)">Предстоящих встреч нет.</div>
<?php else: foreach ($meetings['upcoming'] as $m): ?>
<div class="card" style="background:var(--beige);margin-top:12px">
    <div style="display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap;align-items:flex-start">
        <div>
            <h3 style="margin:0"><?= e($m['title']) ?></h3>
            <div style="font-size:14px;color:var(--ink-800);margin-top:6px">
                <?= e(fmt_datetime($m['starts_at'])) ?> · <?= (int) $m['duration_minutes'] ?> мин · <?= e($m['teacher_name']) ?>
            </div>
            <?php if ($m['description']): ?><p style="font-size:14px;color:var(--text-muted);margin:8px 0 0"><?= e($m['description']) ?></p><?php endif; ?>
        </div>
        <a class="btn btn-primary" href="<?= e($m['link']) ?>" target="_blank" rel="noopener noreferrer">Присоединиться ↗</a>
    </div>
</div>
<?php endforeach; endif; ?>

<h3 style="font-size:16px;margin-top:24px">Прошедшие и отменённые</h3>
<?php if (!$meetings['past']): ?>
<div class="card" style="color:var(--text-muted)">Прошедших встреч нет.</div>
<?php else: ?>
<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Название</th><th>Дата</th><th>Статус</th></tr></thead>
            <tbody>
            <?php foreach ($meetings['past'] as $m): ?>
                <tr>
                    <td style="font-weight:600"><?= e($m['title']) ?></td>
                    <td><?= e(fmt_datetime($m['starts_at'])) ?></td>
                    <td><span class="badge <?= $m['status'] === 'cancelled' ? 'badge-danger' : 'badge-muted' ?>"><?= $m['status'] === 'cancelled' ? 'Отменена' : 'Завершена' ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
