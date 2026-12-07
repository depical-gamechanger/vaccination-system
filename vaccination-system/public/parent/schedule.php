<?php
/**
 * ============================================================
 *  Parent - vaccination dates (full schedule per child)
 * ============================================================
 */

require_once __DIR__ . '/../../src/auth.php';
require_role('parent');

$parentId = (int) current_user()['id'];

/* Children of the logged-in parent (for the filter dropdown). */
$children = fetch_all('SELECT id, name FROM children WHERE parent_id = ? ORDER BY name', [$parentId]);

/* Optional child filter. */
$childFilter = (int) ($_GET['child_id'] ?? 0);

$sql = "SELECT vr.*, v.name AS vaccine_name, v.doses_required, h.name AS hospital_name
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
$sql .= " ORDER BY vr.scheduled_date ASC";

$schedule = fetch_all($sql, $params);

/* Split into upcoming vs past for a clearer dashboard. */
$upcomingRows = [];
$pastRows = [];
foreach ($schedule as $row) {
    if ($row['status'] === 'scheduled' && $row['scheduled_date'] >= date('Y-m-d')) {
        $upcomingRows[] = $row;
    } else {
        $pastRows[] = $row;
    }
}

dashboard_header('Vaccination dates', 'Vaccination Dates');
?>

<form class="filter-bar" method="get" action="">
    <div class="field grow">
        <label for="childFilter">Filter by child</label>
        <select id="childFilter" name="child_id" onchange="this.form.submit()">
            <option value="0">All children</option>
            <?php foreach ($children as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $childFilter === (int) $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label>Upcoming</label>
        <span class="badge badge-warning"><?= count($upcomingRows) ?> scheduled</span>
    </div>
    <div class="field">
        <label>Completed</label>
        <span class="badge badge-success"><?= count($pastRows) ?> records</span>
    </div>
</form>

<div class="split">
    <div class="panel">
        <div class="panel-head">
            <div>
                <h3>Upcoming vaccination dates</h3>
                <span class="muted">Notified automatically on your dashboard</span>
            </div>
        </div>
        <div class="panel-body">
            <?php if (!$upcomingRows): ?>
                <div class="empty"><?= icon('calendar') ?><strong>No upcoming doses</strong>
                    <span>Book a hospital to schedule the next vaccination.</span></div>
            <?php else: ?>
                <div class="timeline">
                    <?php foreach ($upcomingRows as $row): ?>
                        <div class="tl-item">
                            <div class="tl-date">
                                <strong><?= e(date('d', strtotime($row['scheduled_date']))) ?></strong>
                                <small><?= e(date('M', strtotime($row['scheduled_date']))) ?></small>
                            </div>
                            <div class="tl-body">
                                <strong><?= e($row['vaccine_name']) ?> &mdash; dose <?= (int) $row['dose_no'] ?></strong>
                                <p>
                                    Child: <?= e($row['child_name'] ?? '') ?>
                                    <?php if ($row['hospital_name']): ?>
                                        &middot; <?= e($row['hospital_name']) ?>
                                    <?php endif; ?>
                                    &middot; in <?= max(0, (int) ceil((strtotime($row['scheduled_date']) - time()) / 86400)) ?> day(s)
                                </p>
                            </div>
                            <?= badge('scheduled') ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h3>History</h3>
                <span class="muted">Given, missed or cancelled doses</span>
            </div>
        </div>
        <div class="panel-body tight">
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Date</th><th>Vaccine</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (!$pastRows): ?>
                        <tr><td colspan="3">
                            <div class="empty"><?= icon('clock') ?><strong>No past records</strong>
                                <span>Completed doses will be listed here.</span></div>
                        </td></tr>
                    <?php else: foreach ($pastRows as $row): ?>
                        <tr>
                            <td>
                                <strong><?= e(fmt_date($row['given_date'] ?: $row['scheduled_date'])) ?></strong>
                                <span class="cell-sub"><?= e($row['vaccine_name'] ?? '') ?></span>
                            </td>
                            <td>
                                <?= e($row['vaccine_name']) ?>
                                <span class="cell-sub">Dose <?= (int) $row['dose_no'] ?> of <?= (int) ($row['doses_required'] ?? 1) ?></span>
                            </td>
                            <td><?= badge($row['status']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php dashboard_footer(); ?>
