<h1>Мой класс</h1>
<p style="color:var(--text-muted)">Учебный год <?= e($class['academic_year']) ?>. Список одноклассников — только имена, оценки и контакты других учеников не показываются.</p>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;margin-bottom:16px">
    <div class="card">
        <div style="font-size:13px;color:var(--text-muted)">Класс</div>
        <div style="font-family:var(--font-head);font-size:28px;font-weight:700"><?= e($class['name']) ?></div>
    </div>
    <div class="card">
        <div style="font-size:13px;color:var(--text-muted)">Учеников</div>
        <div style="font-family:var(--font-head);font-size:28px;font-weight:700"><?= count($classmates) ?></div>
    </div>
    <div class="card">
        <div style="font-size:13px;color:var(--text-muted)">Преподаватель</div>
        <div style="font-weight:600;margin-top:6px"><?= e(trim($teacher['last_name'] . ' ' . $teacher['first_name'] . ' ' . ($teacher['middle_name'] ?? ''))) ?></div>
    </div>
</div>

<div class="card">
    <h3 style="font-size:16px">Состав класса</h3>
    <div class="table-wrap">
        <table>
            <thead><tr><th>№</th><th>ФИО</th></tr></thead>
            <tbody>
                <?php foreach ($classmates as $i => $c): ?>
                <tr>
                    <td style="color:var(--text-muted)"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></td>
                    <td><?= e(trim($c['last_name'] . ' ' . $c['first_name'] . ' ' . ($c['middle_name'] ?? ''))) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
