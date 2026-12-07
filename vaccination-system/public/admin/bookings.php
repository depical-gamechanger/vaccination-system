<?php
/**
 * ============================================================
 *  Admin - booking details (all confirmed appointments)
 * ============================================================
 */

require_once __DIR__ . '/../../src/auth.php';
require_role('admin');

/* Bookings = approved / completed requests joined with hospital + child. */
$bookings = fetch_all(
    "SELECT ar.id, ar.preferred_date, ar.status, ar.created_at, ar.admin_remark,
            c.name AS child_name, v.name AS vaccine_name, v.doses_required,
            h.name AS hospital_name, h.location, u.name AS parent_name
       FROM appointment_requests ar
       JOIN children c    ON c.id = ar.child_id
       JOIN vaccines v    ON v.id = ar.vaccine_id
       JOIN hospitals h   ON h.id = ar.hospital_id
       JOIN users u       ON u.id = ar.parent_id
      WHERE ar.status IN ('approved','completed')
      ORDER BY ar.preferred_date ASC"
);

/* Summary counters on top. */
$approvedCount = (int) scalar("SELECT COUNT(*) FROM appointment_requests WHERE status = 'approved'");
$completedCount = (int) scalar("SELECT COUNT(*) FROM appointment_requests WHERE status = 'completed'");

dashboard_header('Booking details', 'Bookings');
?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="hv-ico teal"><?= icon('check') ?></span>
        <div>
            <div class="stat-num"><?= $approvedCount ?></div>
            <div class="stat-label">Confirmed bookings</div>
            <div class="stat-hint"><?= icon('clock') ?> Awaiting hospital visit</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico sky"><?= icon('syringe') ?></span>
        <div>
            <div class="stat-num"><?= $completedCount ?></div>
            <div class="stat-label">Completed visits</div>
            <div class="stat-hint"><?= icon('check') ?> Marked vaccinated</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico navy"><?= icon('calendar') ?></span>
        <div>
            <div class="stat-num"><?= count($bookings) ?></div>
            <div class="stat-label">Total bookings</div>
            <div class="stat-hint"><?= icon('arrow') ?> Approved + completed</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico amber"><?= icon('hospital') ?></span>
        <div>
            <div class="stat-num"><?= (int) scalar('SELECT COUNT(DISTINCT hospital_id) FROM appointment_requests') ?></div>
            <div class="stat-label">Hospitals serving</div>
            <div class="stat-hint"><?= icon('pin') ?> With active bookings</div>
        </div>
    </div>
</div>

<div class="filter-bar">
    <div class="field grow">
        <label for="bookSearch">Search</label>
        <div class="search-box">
            <?= icon('search') ?>
            <input type="text" id="bookSearch" data-search-target=".book-row"
                   placeholder="Search by child, vaccine, hospital or parent...">
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <div>
            <h3>Booking details</h3>
            <span class="muted">All appointments approved by the administration</span>
        </div>
    </div>
    <div class="panel-body tight">
        <div class="table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Booking</th>
                    <th>Child / guardian</th>
                    <th>Vaccine</th>
                    <th>Hospital</th>
                    <th>Visit date</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$bookings): ?>
                    <tr><td colspan="6">
                        <div class="empty"><?= icon('calendar') ?><strong>No bookings yet</strong>
                            <span>Approve a parent request to create the first booking.</span></div>
                    </td></tr>
                <?php else: foreach ($bookings as $b): ?>
                    <tr class="book-row">
                        <td>
                            <strong>#<?= (int) $b['id'] ?></strong>
                            <span class="cell-sub">Requested <?= e(fmt_date($b['created_at'])) ?></span>
                        </td>
                        <td>
                            <strong><?= e($b['child_name']) ?></strong>
                            <span class="cell-sub"><?= e($b['parent_name']) ?></span>
                        </td>
                        <td>
                            <?= e($b['vaccine_name']) ?>
                            <span class="cell-sub"><?= (int) $b['doses_required'] ?> dose schedule</span>
                        </td>
                        <td>
                            <?= e($b['hospital_name']) ?>
                            <span class="cell-sub"><?= e($b['location']) ?></span>
                        </td>
                        <td>
                            <strong><?= e(fmt_date($b['preferred_date'])) ?></strong>
                            <?php if ($b['admin_remark']): ?>
                                <span class="cell-sub"><?= e($b['admin_remark']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= badge($b['status']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php dashboard_footer(); ?>
