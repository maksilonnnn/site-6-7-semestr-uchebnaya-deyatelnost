<h1>Мои оценки</h1>
<p style="color:var(--text-muted)">Оценки выставляет преподаватель вручную. Баллы теста самоконтроля оценкой не являются.</p>

<div class="card">
    <?php if (!$grades): ?>
        <div style="color:var(--text-muted);padding:20px 0">Оценок пока нет — пройдите тесты, преподаватель выставит оценки в журнале.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>За что</th><th>Тип</th><th>Оценка</th><th>Дата</th><th>Преподаватель</th><th>Комментарий</th></tr>
            </thead>
            <tbody>
                <?php foreach ($grades as $g): ?>
                <tr>
                    <td style="font-weight:600"><?= e($g['test_title'] ?? $g['topic_title'] ?? '—') ?></td>
                    <td><span class="badge"><?= $g['scope'] === 'test' ? 'За тест' : 'За тему' ?></span></td>
                    <td><span class="grade-cell g<?= (int) $g['value'] ?>"><?= (int) $g['value'] ?></span></td>
                    <td><?= e(fmt_date($g['graded_at'])) ?></td>
                    <td><?= e($g['teacher_name']) ?></td>
                    <td style="color:var(--text-muted)"><?= e($g['comment'] ?? '') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<div class="card" style="margin-top:16px">
    <div style="display:flex;justify-content:space-between;align-items:center">
        <div>
            <div style="font-size:13px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.08em">Средняя по теме</div>
            <div style="font-family:var(--font-head);font-size:28px;font-weight:700"><?= $avg !== null ? e(number_format($avg, 1, ',', '')) : '—' ?></div>
        </div>
        <div style="font-size:13px;color:var(--text-muted);max-width:420px">
            Среднее арифметическое всех оценок, привязанных к теме (за тесты и за тему), округлённое до 1 знака.
        </div>
    </div>
</div>
