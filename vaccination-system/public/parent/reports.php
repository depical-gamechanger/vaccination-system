<?php
/**
 * ============================================================
 *  Parent - report of vaccination taken (per child)
 * ============================================================
 */

require_once __DIR__ . '/../../src/auth.php';
require_role('parent');

$parentId = (int) current_user()['id'];
$children = fetch_all('SELECT id, name FROM children WHERE parent_id = ? ORDER BY name', [$parentId]);

$childFilter = (int) ($_GET['child_id'] ?? 0);

$sql = "SELECT vr.*, v.name AS vaccine_name, v.doses_required, h.name AS hospital_name, c.name AS child_name
          FROM vaccination_records vr
          JOIN children c ON c.id = vr.child_id
          JOIN vaccines v ON v.id = vr.vaccine_id
          LEFT JOIN hospitals h ON h.id = vr.hospital_id
         WHERE c.parent_id = ?";
$params = [$parentId];
if ($childFilter > 0) {
    $sql .= ' AND vr.child_id = ?';
    $params[] = $childFilter;
}
$sql .= " ORDER BY vr.scheduled_date DESC";

$rows = fetch_all($sql, $params);

/* Per-child completion summary. */
$given = 0;
$scheduled = 0;
foreach ($rows as $r) {
    if ($r['status'] === 'vaccinated') $given++;
    elseif ($r['status'] === 'scheduled') $scheduled++;
}

dashboard_header('Vaccination report', 'Vaccination Report');
?>

<form class="filter-bar" method="get" action="">
    <div class="field grow">
        <label for="repChild">Select child</label>
        <select id="repChild" name="child_id" onchange="this.form.submit()">
            <option value="0">All children</option>
            <?php foreach ($children as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $childFilter === (int) $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label>Taken</label>
        <span class="badge badge-success"><?= $given ?> doses</span>
    </div>
    <div class="field">
        <label>Scheduled</label>
        <span class="badge badge-warning"><?= $scheduled ?> doses</span>
    </div>
    <div class="field">
        <label>&nbsp;</label>
        <button class="btn btn-ghost btn-sm" type="button" onclick="window.print()">Print report</button>
    </div>
</form>

<div class="panel">
    <div class="panel-head">
        <div>
            <h3>Report of vaccination taken</h3>
            <span class="muted">Complete dose history for your infants and children</span>
        </div>
        <span class="badge badge-neutral"><?= count($rows) ?> records</span>
    </div>
    <div class="panel-body tight">
        <div class="table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Scheduled</th>
                    <th>Child</th>
                    <th>Vaccine</th>
                    <th>Dose</th>
                    <th>Hospital</th>
                    <th>Given on</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="7">
                        <div class="empty"><?= icon('chart') ?><strong>No vaccination records</strong>
                            <span>Records appear here once doses are scheduled or completed.</span></div>
                    </td></tr>
                <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td><strong><?= e(fmt_date($r['scheduled_date'])) ?></strong></td>
                        <td><?= e($r['child_name']) ?></td>
                        <td>
                            <strong><?= e($r['vaccine_name']) ?></strong>
                            <?php if ($r['notes']): ?>
                                <span class="cell-sub"><?= e($r['notes']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= (int) $r['dose_no'] ?> / <?= (int) ($r['doses_required'] ?? 1) ?></td>
                        <td><?= $r['hospital_name'] ? e($r['hospital_name']) : '<span class="muted">Not assigned</span>' ?></td>
                        <td><?= $r['given_date'] ? e(fmt_date($r['given_date'])) : '<span class="muted">-</span>' ?></td>
                        <td><?= badge($r['status']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php dashboard_footer(); ?>
