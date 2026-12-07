<?php
/**
 * ============================================================
 *  Admin dashboard - overview counters & quick actions
 * ============================================================
 */

require_once __DIR__ . '/../../src/auth.php';
require_role('admin');

/* Overview metrics used by the four stat cards. */
$totalChildren   = (int) scalar('SELECT COUNT(*) FROM children');
$pendingRequests = (int) scalar("SELECT COUNT(*) FROM appointment_requests WHERE status = 'pending'");
$activeHospitals = (int) scalar('SELECT COUNT(*) FROM hospitals');
$dosesDone       = (int) scalar("SELECT COUNT(*) FROM vaccination_records WHERE status = 'vaccinated'");

/* Upcoming doses in the next 30 days (feeds the right-hand panel). */
$upcoming = fetch_all(
    "SELECT vr.scheduled_date, vr.status, c.name AS child_name, v.name AS vaccine_name, h.name AS hospital_name
       FROM vaccination_records vr
       JOIN children c   ON c.id = vr.child_id
       JOIN vaccines v   ON v.id = vr.vaccine_id
       LEFT JOIN hospitals h ON h.id = vr.hospital_id
      WHERE vr.scheduled_date >= CURDATE() AND vr.status = 'scheduled'
      ORDER BY vr.scheduled_date ASC
      LIMIT 8"
);

/* Latest pending requests for quick approval. */
$recentRequests = fetch_all(
    "SELECT ar.id, ar.preferred_date, ar.status, c.name AS child_name, v.name AS vaccine_name, h.name AS hospital_name
       FROM appointment_requests ar
       JOIN children c    ON c.id = ar.child_id
       JOIN vaccines v    ON v.id = ar.vaccine_id
       JOIN hospitals h   ON h.id = ar.hospital_id
      ORDER BY ar.created_at DESC
      LIMIT 6"
);

dashboard_header('Dashboard', 'Dashboard');
?>

<!-- ===== Stat cards ===== -->
<div class="stat-grid">
    <div class="stat-card">
        <span class="hv-ico teal"><?= icon('child') ?></span>
        <div>
            <div class="stat-num"><?= $totalChildren ?></div>
            <div class="stat-label">Registered children</div>
            <div class="stat-hint"><?= icon('arrow') ?> Full profiles available</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico amber"><?= icon('clipboard') ?></span>
        <div>
            <div class="stat-num"><?= $pendingRequests ?></div>
            <div class="stat-label">Pending requests</div>
            <div class="stat-hint"><?= icon('clock') ?> Awaiting approval</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico navy"><?= icon('hospital') ?></span>
        <div>
            <div class="stat-num"><?= $activeHospitals ?></div>
            <div class="stat-label">Hospitals on platform</div>
            <div class="stat-hint"><?= icon('pin') ?> Nationwide network</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico sky"><?= icon('syringe') ?></span>
        <div>
            <div class="stat-num"><?= $dosesDone ?></div>
            <div class="stat-label">Doses administered</div>
            <div class="stat-hint"><?= icon('check') ?> Confirmed by hospitals</div>
        </div>
    </div>
</div>

<!-- ===== Split: upcoming + requests ===== -->
<div class="split">
    <div class="panel">
        <div class="panel-head">
            <div>
                <h3>Upcoming vaccinations</h3>
                <span class="muted">Next 30 days across every child</span>
            </div>
            <a class="mini-btn" href="<?= e(APP_URL) ?>/public/admin/reports.php"><?= icon('chart') ?> Full report</a>
        </div>
        <div class="panel-body">
            <?php if (!$upcoming): ?>
                <div class="empty"><?= icon('calendar') ?><strong>No scheduled doses</strong>
                    <span>Approved bookings will appear here automatically.</span></div>
            <?php else: ?>
                <div class="timeline">
                    <?php foreach ($upcoming as $row): $d = date('d', strtotime($row['scheduled_date'])); $m = date('M', strtotime($row['scheduled_date'])); ?>
                        <div class="tl-item">
                            <div class="tl-date"><strong><?= e($d) ?></strong><small><?= e($m) ?></small></div>
                            <div class="tl-body">
                                <strong><?= e($row['vaccine_name']) ?> &mdash; <?= e($row['child_name']) ?></strong>
                                <p><?= $row['hospital_name'] ? e($row['hospital_name']) : 'Hospital not assigned yet' ?> &middot; <?= e(fmt_date($row['scheduled_date'])) ?></p>
                            </div>
                            <?= badge($row['status']) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h3>Latest requests</h3>
                <span class="muted">Approve or reject from here</span>
            </div>
            <a class="mini-btn" href="<?= e(APP_URL) ?>/public/admin/requests.php"><?= icon('clipboard') ?> Open</a>
        </div>
        <div class="panel-body tight">
            <div class="table-wrap">
                <table class="data">
                    <thead>
                    <tr><th>Child / vaccine</th><th>Preferred</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$recentRequests): ?>
                        <tr><td colspan="3">
                            <div class="empty"><?= icon('clipboard') ?><strong>No requests yet</strong>
                                <span>Parent bookings will land here.</span></div>
                        </td></tr>
                    <?php else: foreach ($recentRequests as $r): ?>
                        <tr>
                            <td>
                                <strong><?= e($r['child_name']) ?></strong>
                                <span class="cell-sub"><?= e($r['vaccine_name']) ?> &middot; <?= e($r['hospital_name']) ?></span>
                            </td>
                            <td><?= e(fmt_date($r['preferred_date'])) ?></td>
                            <td><?= badge($r['status']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ===== Quick actions ===== -->
<div class="panel">
    <div class="panel-head"><h3>Quick actions</h3></div>
    <div class="panel-body btn-row">
        <a class="btn btn-dark" href="<?= e(APP_URL) ?>/public/admin/requests.php"><?= icon('check') ?> Review requests</a>
        <a class="btn btn-ghost" href="<?= e(APP_URL) ?>/public/admin/vaccines.php"><?= icon('syringe') ?> Manage vaccines</a>
        <a class="btn btn-ghost" href="<?= e(APP_URL) ?>/public/admin/hospitals.php"><?= icon('hospital') ?> Add hospital</a>
        <a class="btn btn-ghost" href="<?= e(APP_URL) ?>/public/admin/children.php"><?= icon('child') ?> Child details</a>
        <a class="btn btn-ghost" href="<?= e(APP_URL) ?>/public/admin/reports.php"><?= icon('chart') ?> Date-wise report</a>
    </div>
</div>

<?php dashboard_footer(); ?>
