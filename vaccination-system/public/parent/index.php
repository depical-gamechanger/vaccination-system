<?php
/**
 * ============================================================
 *  Parent dashboard - upcoming vaccinations & quick overview
 * ============================================================
 */

require_once __DIR__ . '/../../src/auth.php';
require_role('parent');

$parentId = (int) current_user()['id'];

$childCount     = (int) scalar('SELECT COUNT(*) FROM children WHERE parent_id = ?', [$parentId]);
$pendingCount   = (int) scalar("SELECT COUNT(*) FROM appointment_requests WHERE parent_id = ? AND status = 'pending'", [$parentId]);
$doneCount      = (int) scalar(
    "SELECT COUNT(*) FROM vaccination_records vr
       JOIN children c ON c.id = vr.child_id
      WHERE c.parent_id = ? AND vr.status = 'vaccinated'",
    [$parentId]
);
$upcomingCount  = (int) scalar(
    "SELECT COUNT(*) FROM vaccination_records vr
       JOIN children c ON c.id = vr.child_id
      WHERE c.parent_id = ? AND vr.status = 'scheduled'",
    [$parentId]
);

/* Next scheduled doses with child + hospital context. */
$upcoming = fetch_all(
    "SELECT vr.scheduled_date, vr.status, c.name AS child_name, v.name AS vaccine_name,
            h.name AS hospital_name, h.location
       FROM vaccination_records vr
       JOIN children c ON c.id = vr.child_id
       JOIN vaccines v ON v.id = vr.vaccine_id
       LEFT JOIN hospitals h ON h.id = vr.hospital_id
      WHERE c.parent_id = ? AND vr.status = 'scheduled' AND vr.scheduled_date >= CURDATE()
      ORDER BY vr.scheduled_date ASC
      LIMIT 8",
    [$parentId]
);

/* Recent requests raised by this parent. */
$myRequests = fetch_all(
    "SELECT ar.id, ar.status, ar.preferred_date, ar.admin_remark, ar.created_at,
            c.name AS child_name, v.name AS vaccine_name, h.name AS hospital_name
       FROM appointment_requests ar
       JOIN children c  ON c.id = ar.child_id
       JOIN vaccines v  ON v.id = ar.vaccine_id
       JOIN hospitals h ON h.id = ar.hospital_id
      WHERE ar.parent_id = ?
      ORDER BY ar.created_at DESC
      LIMIT 6",
    [$parentId]
);

dashboard_header('Dashboard', 'Dashboard');
?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="hv-ico teal"><?= icon('child') ?></span>
        <div>
            <div class="stat-num"><?= $childCount ?></div>
            <div class="stat-label">My children</div>
            <div class="stat-hint"><?= icon('arrow') ?> Profiles on record</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico sky"><?= icon('calendar') ?></span>
        <div>
            <div class="stat-num"><?= $upcomingCount ?></div>
            <div class="stat-label">Upcoming doses</div>
            <div class="stat-hint"><?= icon('clock') ?> Scheduled visits</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico amber"><?= icon('clipboard') ?></span>
        <div>
            <div class="stat-num"><?= $pendingCount ?></div>
            <div class="stat-label">Pending requests</div>
            <div class="stat-hint"><?= icon('info') ?> Awaiting admin approval</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico navy"><?= icon('syringe') ?></span>
        <div>
            <div class="stat-num"><?= $doneCount ?></div>
            <div class="stat-label">Vaccines taken</div>
            <div class="stat-hint"><?= icon('check') ?> Confirmed doses</div>
        </div>
    </div>
</div>

<div class="split">
    <!-- Upcoming vaccinations -->
    <div class="panel">
        <div class="panel-head">
            <div>
                <h3>Upcoming vaccinations</h3>
                <span class="muted">Notifications for the next scheduled doses</span>
            </div>
            <a class="mini-btn" href="<?= e(APP_URL) ?>/public/parent/schedule.php"><?= icon('calendar') ?> Full schedule</a>
        </div>
        <div class="panel-body">
            <?php if (!$upcoming): ?>
                <div class="empty"><?= icon('bell') ?><strong>Nothing scheduled right now</strong>
                    <span>Book a hospital to start a vaccination schedule.</span></div>
            <?php else: ?>
                <div class="timeline">
                    <?php foreach ($upcoming as $row): ?>
                        <div class="tl-item">
                            <div class="tl-date">
                                <strong><?= e(date('d', strtotime($row['scheduled_date']))) ?></strong>
                                <small><?= e(date('M', strtotime($row['scheduled_date']))) ?></small>
                            </div>
                            <div class="tl-body">
                                <strong><?= e($row['vaccine_name']) ?> &mdash; <?= e($row['child_name']) ?></strong>
                                <p><?= $row['hospital_name'] ? e($row['hospital_name']) . ', ' . e($row['location']) : 'Hospital not assigned yet' ?></p>
                            </div>
                            <?= badge('scheduled') ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent requests -->
    <div class="panel">
        <div class="panel-head">
            <div>
                <h3>My requests</h3>
                <span class="muted">Latest hospital bookings</span>
            </div>
            <a class="mini-btn" href="<?= e(APP_URL) ?>/public/parent/book.php"><?= icon('plus') ?> Book</a>
        </div>
        <div class="panel-body tight">
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Request</th><th>Vaccine</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (!$myRequests): ?>
                        <tr><td colspan="3">
                            <div class="empty"><?= icon('clipboard') ?><strong>No requests yet</strong>
                                <span>Your bookings will appear here.</span></div>
                        </td></tr>
                    <?php else: foreach ($myRequests as $r): ?>
                        <tr>
                            <td>
                                <strong><?= e($r['child_name']) ?></strong>
                                <span class="cell-sub"><?= e($r['hospital_name']) ?> &middot; <?= e(fmt_date($r['preferred_date'])) ?></span>
                            </td>
                            <td><?= e($r['vaccine_name']) ?></td>
                            <td>
                                <?= badge($r['status']) ?>
                                <?php if ($r['admin_remark']): ?>
                                    <span class="cell-sub"><?= e($r['admin_remark']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head"><h3>Quick actions</h3></div>
    <div class="panel-body btn-row">
        <a class="btn btn-dark" href="<?= e(APP_URL) ?>/public/parent/book.php"><?= icon('hospital') ?> Book a hospital</a>
        <a class="btn btn-ghost" href="<?= e(APP_URL) ?>/public/parent/children.php"><?= icon('child') ?> Manage children</a>
        <a class="btn btn-ghost" href="<?= e(APP_URL) ?>/public/parent/schedule.php"><?= icon('calendar') ?> Vaccination dates</a>
        <a class="btn btn-ghost" href="<?= e(APP_URL) ?>/public/parent/reports.php"><?= icon('chart') ?> Vaccination report</a>
    </div>
</div>

<?php dashboard_footer(); ?>
