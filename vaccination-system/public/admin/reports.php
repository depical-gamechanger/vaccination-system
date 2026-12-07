<?php
/**
 * ============================================================
 *  Admin - date-wise vaccination report
 * ============================================================
 *  Filters every vaccination record by date range, vaccine,
 *  hospital and status - exactly the report the specification
 *  requires (child + vaccination, date wise).
 * ============================================================
 */

require_once __DIR__ . '/../../src/auth.php';
require_role('admin');

/* ---------- Filter inputs ---------- */
$from   = $_GET['from']   ?? date('Y-m-01');           // default: 1st of current month
$to     = $_GET['to']     ?? date('Y-m-d');
$status = in_array($_GET['status'] ?? '', ['scheduled', 'vaccinated', 'missed', 'cancelled'], true)
    ? $_GET['status'] : '';
$vaccineId = (int) ($_GET['vaccine_id'] ?? 0);
$hospitalId = (int) ($_GET['hospital_id'] ?? 0);

/* Build the WHERE clause dynamically (bound parameters only). */
$where  = ['vr.scheduled_date BETWEEN ? AND ?'];
$params = [$from, $to];

if ($status !== '')    { $where[] = 'vr.status = ?';   $params[] = $status; }
if ($vaccineId > 0)    { $where[] = 'vr.vaccine_id = ?'; $params[] = $vaccineId; }
if ($hospitalId > 0)   { $where[] = 'vr.hospital_id = ?'; $params[] = $hospitalId; }
$whereSql = implode(' AND ', $where);

$records = fetch_all(
    "SELECT vr.*, c.name AS child_name, c.date_of_birth, v.name AS vaccine_name,
            h.name AS hospital_name, u.name AS parent_name
       FROM vaccination_records vr
       JOIN children c   ON c.id = vr.child_id
       JOIN vaccines v   ON v.id = vr.vaccine_id
       LEFT JOIN hospitals h ON h.id = vr.hospital_id
       JOIN users u      ON u.id = c.parent_id
      WHERE $whereSql
      ORDER BY vr.scheduled_date DESC, c.name ASC",
    $params
);

/* Report summary derived from the same filtered set. */
$given   = 0; $pending = 0;
foreach ($records as $r) {
    if ($r['status'] === 'vaccinated') $given++;
    elseif ($r['status'] === 'scheduled') $pending++;
}

$vaccineOptions  = fetch_all('SELECT id, name FROM vaccines ORDER BY name');
$hospitalOptions = fetch_all('SELECT id, name FROM hospitals ORDER BY name');

dashboard_header('Vaccination report', 'Reports');
?>

<!-- ===== Filter form ===== -->
<form class="filter-bar" method="get" action="">
    <div class="field">
        <label for="f_from">From date</label>
        <input type="date" id="f_from" name="from" value="<?= e($from) ?>">
    </div>
    <div class="field">
        <label for="f_to">To date</label>
        <input type="date" id="f_to" name="to" value="<?= e($to) ?>">
    </div>
    <div class="field">
        <label for="f_status">Status</label>
        <select id="f_status" name="status">
            <option value="">All statuses</option>
            <option value="vaccinated" <?= $status === 'vaccinated' ? 'selected' : '' ?>>Vaccinated</option>
            <option value="scheduled" <?= $status === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
            <option value="missed" <?= $status === 'missed' ? 'selected' : '' ?>>Missed</option>
            <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
        </select>
    </div>
    <div class="field">
        <label for="f_vaccine">Vaccine</label>
        <select id="f_vaccine" name="vaccine_id">
            <option value="0">All vaccines</option>
            <?php foreach ($vaccineOptions as $vo): ?>
                <option value="<?= (int) $vo['id'] ?>" <?= $vaccineId === (int) $vo['id'] ? 'selected' : '' ?>>
                    <?= e($vo['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="f_hospital">Hospital</label>
        <select id="f_hospital" name="hospital_id">
            <option value="0">All hospitals</option>
            <?php foreach ($hospitalOptions as $ho): ?>
                <option value="<?= (int) $ho['id'] ?>" <?= $hospitalId === (int) $ho['id'] ? 'selected' : '' ?>>
                    <?= e($ho['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label>&nbsp;</label>
        <div class="btn-row">
            <button class="btn btn-dark btn-sm" type="submit"><?= icon('search') ?> Apply</button>
            <button class="btn btn-ghost btn-sm" type="button" data-confirm-click="Clear all filters and show the default month?"
                    onclick="window.location.href='<?= e(APP_URL) ?>/public/admin/reports.php'">Reset</button>
            <button class="btn btn-ghost btn-sm" type="button" onclick="window.print()">Print</button>
        </div>
    </div>
</form>

<!-- ===== Summary ===== -->
<div class="stat-grid">
    <div class="stat-card">
        <span class="hv-ico navy"><?= icon('clipboard') ?></span>
        <div>
            <div class="stat-num"><?= count($records) ?></div>
            <div class="stat-label">Records in range</div>
            <div class="stat-hint"><?= icon('calendar') ?> <?= e(fmt_date($from)) ?> &rarr; <?= e(fmt_date($to)) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico teal"><?= icon('check') ?></span>
        <div>
            <div class="stat-num"><?= $given ?></div>
            <div class="stat-label">Vaccinated</div>
            <div class="stat-hint"><?= icon('syringe') ?> Doses confirmed</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico amber"><?= icon('clock') ?></span>
        <div>
            <div class="stat-num"><?= $pending ?></div>
            <div class="stat-label">Still scheduled</div>
            <div class="stat-hint"><?= icon('calendar') ?> Awaiting visit</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico sky"><?= icon('chart') ?></span>
        <div>
            <div class="stat-num"><?= count($records) ? round($given / max(1, count($records)) * 100) : 0 ?>%</div>
            <div class="stat-label">Completion rate</div>
            <div class="stat-hint"><?= icon('arrow') ?> Vaccinated / total</div>
        </div>
    </div>
</div>

<!-- ===== Report table ===== -->
<div class="panel">
    <div class="panel-head">
        <div>
            <h3>Date-wise vaccination report</h3>
            <span class="muted">Child, vaccine, hospital and status for <?= e(fmt_date($from)) ?> &ndash; <?= e(fmt_date($to)) ?></span>
        </div>
        <span class="badge badge-neutral"><?= count($records) ?> rows</span>
    </div>
    <div class="panel-body tight">
        <div class="table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Scheduled</th>
                    <th>Child</th>
                    <th>Guardian</th>
                    <th>Vaccine</th>
                    <th>Dose</th>
                    <th>Hospital</th>
                    <th>Given on</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$records): ?>
                    <tr><td colspan="8">
                        <div class="empty"><?= icon('chart') ?><strong>No records for this filter</strong>
                            <span>Widen the date range or clear the filters.</span></div>
                    </td></tr>
                <?php else: foreach ($records as $r): ?>
                    <tr>
                        <td><strong><?= e(fmt_date($r['scheduled_date'])) ?></strong></td>
                        <td>
                            <strong><?= e($r['child_name']) ?></strong>
                            <span class="cell-sub">DOB <?= e(fmt_date($r['date_of_birth'])) ?></span>
                        </td>
                        <td><?= e($r['parent_name']) ?></td>
                        <td><?= e($r['vaccine_name']) ?></td>
                        <td>Dose <?= (int) $r['dose_no'] ?></td>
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
