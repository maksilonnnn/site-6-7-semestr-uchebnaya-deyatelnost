<h1>Встречи</h1>
<p style="color:var(--text-muted)">Ссылка обязательна и должна начинаться с https://. Ученики получат уведомление о создании и отмене.</p>

<div class="card" style="max-width:640px">
    <h3 style="font-size:16px">Назначить встречу</h3>
    <form method="post" data-loading>
        <?= csrf_field() ?>
        <div class="field"><label>Название</label>
            <input name="title" placeholder="Практикум по операционным системам" required></div>
        <div class="field"><label>Класс</label>
            <select name="class_id" required>
                <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
            </select></div>
        <div style="display:flex;gap:14px">
            <div class="field" style="flex:1"><label>Дата и время</label>
                <input type="datetime-local" name="starts_at" required></div>
            <div class="field" style="width:160px"><label>Длительность (мин)</label>
                <input type="number" name="duration_minutes" min="15" max="180" value="45"></div>
        </div>
        <div class="field"><label>Ссылка на встречу</label>
            <input name="link" placeholder="https://mts-link.ru/…" required></div>
        <div class="field"><label>Описание</label>
            <input name="description" maxlength="500"></div>
        <button type="submit" class="btn btn-primary">Назначить встречу</button>
    </form>
</div>

<?php foreach ($classes as $c): $m = $byClass[(int) $c['id']]; ?>
    <h3 style="font-size:16px;margin-top:20px"><?= e($c['name']) ?></h3>
    <?php if (!$m['upcoming'] && !$m['past']): ?>
        <div class="card" style="color:var(--text-muted)">Встреч ещё нет.</div>
    <?php else: ?>
    <div class="card">
        <div class="table-wrap"><table>
            <thead><tr><th>Название</th><th>Дата</th><th>Статус</th><th>Ссылка</th><th></th></tr></thead>
            <tbody>
            <?php foreach (array_merge($m['upcoming'], $m['past']) as $mt): ?>
                <tr>
                    <td style="font-weight:600"><?= e($mt['title']) ?></td>
                    <td><?= e(fmt_datetime($mt['starts_at'])) ?> · <?= (int) $mt['duration_minutes'] ?> мин</td>
                    <td>
                        <?php if ($mt['status'] === 'cancelled'): ?><span class="badge badge-danger">Отменена</span>
                        <?php elseif ($mt['starts_at'] >= now()): ?><span class="badge badge-success">Запланирована</span>
                        <?php else: ?><span class="badge badge-muted">Завершена</span><?php endif; ?>
                    </td>
                    <td><a href="<?= e($mt['link']) ?>" target="_blank" rel="noopener noreferrer" style="font-size:13px">открыть ↗</a></td>
                    <td>
                        <?php if ($mt['status'] === 'scheduled'): ?>
                        <form method="post" data-confirm="Отменить встречу? Ученики получат уведомление.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="cancel">
                            <input type="hidden" name="meeting_id" value="<?= (int) $mt['id'] ?>">
                            <button class="btn btn-danger btn-sm">Отменить</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
    <?php endif; ?>
<?php endforeach; ?>
