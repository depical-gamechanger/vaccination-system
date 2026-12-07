<?php
/**
 * ============================================================
 *  Hospital dashboard - received appointments overview
 * ============================================================
 */

require_once __DIR__ . '/../../src/auth.php';
require_role('hospital');

$hospital = current_hospital();
if (!$hospital) {
    flash('error', 'Your hospital profile could not be found. Please contact the administrator.');
    redirect('/public/logout.php');
}
$hid = (int) $hospital['id'];

$pendingVisits = (int) scalar(
    "SELECT COUNT(*) FROM appointment_requests WHERE hospital_id = ? AND status = 'approved'",
    [$hid]
);
$completedVisits = (int) scalar(
    "SELECT COUNT(*) FROM appointment_requests WHERE hospital_id = ? AND status = 'completed'",
    [$hid]
);
$dosesDone = (int) scalar(
    "SELECT COUNT(*) FROM vaccination_records WHERE hospital_id = ? AND status = 'vaccinated'",
    [$hid]
);
$scheduled = (int) scalar(
    "SELECT COUNT(*) FROM vaccination_records WHERE hospital_id = ? AND status = 'scheduled'",
    [$hid]
);

/* Approved appointments waiting for the visit. */
$visits = fetch_all(
    "SELECT ar.id, ar.preferred_date, ar.status, c.name AS child_name, c.date_of_birth,
            v.name AS vaccine_name, u.name AS parent_name, u.phone AS parent_phone
       FROM appointment_requests ar
       JOIN children c ON c.id = ar.child_id
       JOIN vaccines v ON v.id = ar.vaccine_id
       JOIN users u    ON u.id = ar.parent_id
      WHERE ar.hospital_id = ? AND ar.status IN ('approved','completed')
      ORDER BY FIELD(ar.status,'approved','completed'), ar.preferred_date ASC
      LIMIT 10",
    [$hid]
);

dashboard_header('Dashboard', 'Dashboard');
?>

<div class="notice">
    <?= icon('info') ?>
    <span><strong><?= e($hospital['name']) ?></strong> &middot; <?= e($hospital['address']) ?> &middot;
        <?= e($hospital['phone']) ?></span>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <span class="hv-ico amber"><?= icon('clock') ?></span>
        <div>
            <div class="stat-num"><?= $pendingVisits ?></div>
            <div class="stat-label">Visits awaiting</div>
            <div class="stat-hint"><?= icon('calendar') ?> Approved appointments</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico teal"><?= icon('check') ?></span>
        <div>
            <div class="stat-num"><?= $dosesDone ?></div>
            <div class="stat-label">Doses vaccinated</div>
            <div class="stat-hint"><?= icon('syringe') ?> Status confirmed</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico sky"><?= icon('clipboard') ?></span>
        <div>
            <div class="stat-num"><?= $completedVisits ?></div>
            <div class="stat-label">Completed bookings</div>
            <div class="stat-hint"><?= icon('check') ?> Fully processed</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico navy"><?= icon('calendar') ?></span>
        <div>
            <div class="stat-num"><?= $scheduled ?></div>
            <div class="stat-label">Scheduled doses</div>
            <div class="stat-hint"><?= icon('bell') ?> In record system</div>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <div>
            <h3>Upcoming appointments</h3>
            <span class="muted">Approved by the administration and forwarded to you</span>
        </div>
        <a class="mini-btn" href="<?= e(APP_URL) ?>/public/hospital/appointments.php"><?= icon('clipboard') ?> Manage all</a>
    </div>
    <div class="panel-body tight">
        <div class="table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Date</th>
                    <th>Child</th>
                    <th>Vaccine</th>
                    <th>Guardian</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$visits): ?>
                    <tr><td colspan="5">
                        <div class="empty"><?= icon('hospital') ?><strong>No appointments yet</strong>
                            <span>Approved bookings from parents will appear here.</span></div>
                    </td></tr>
                <?php else: foreach ($visits as $v): ?>
                    <tr>
                        <td>
                            <strong><?= e(fmt_date($v['preferred_date'])) ?></strong>
                            <span class="cell-sub">Request #<?= (int) $v['id'] ?></span>
                        </td>
                        <td>
                            <strong><?= e($v['child_name']) ?></strong>
                            <span class="cell-sub"><?= e(age_from($v['date_of_birth'])) ?> old</span>
                        </td>
                        <td><?= e($v['vaccine_name']) ?></td>
                        <td>
                            <?= e($v['parent_name']) ?>
                            <span class="cell-sub"><?= e($v['parent_phone']) ?></span>
                        </td>
                        <td><?= badge($v['status']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head"><h3>Quick actions</h3></div>
    <div class="panel-body btn-row">
        <a class="btn btn-dark" href="<?= e(APP_URL) ?>/public/hospital/appointments.php"><?= icon('check') ?> Update vaccine status</a>
        <a class="btn btn-ghost" href="<?= e(APP_URL) ?>/public/hospital/profile.php"><?= icon('user') ?> Hospital profile</a>
    </div>
</div>

<?php dashboard_footer(); ?>
