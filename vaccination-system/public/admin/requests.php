<?php
/**
 * ============================================================
 *  Admin - parent requests: approve or reject
 * ============================================================
 *  Approving a request confirms the booking AND creates the
 *  scheduled vaccination record the hospital will work on.
 * ============================================================
 */

require_once __DIR__ . '/../../src/auth.php';
require_role('admin');

/* ----------------------------------------------------------
 * Handle decision POST (approve / reject)
 * ---------------------------------------------------------- */
if (is_post()) {
    $requestId = (int) (post('request_id') ?? 0);
    $action    = post('action');
    $remark    = post('remark');

    $req = fetch_one(
        "SELECT ar.* FROM appointment_requests ar WHERE ar.id = ? AND ar.status = 'pending'",
        [$requestId]
    );

    if (!$req) {
        flash('error', 'Request not found or already decided.');
    } elseif ($action === 'approve') {
        execute(
            "UPDATE appointment_requests
                SET status = 'approved', admin_remark = ?, decided_at = NOW()
              WHERE id = ?",
            [$remark, $requestId]
        );

        /* Create the scheduled dose linked to the chosen hospital. */
        $doseNo = (int) scalar(
            'SELECT COALESCE(MAX(dose_no), 0) + 1 FROM vaccination_records
              WHERE child_id = ? AND vaccine_id = ?',
            [$req['child_id'], $req['vaccine_id']]
        );

        execute(
            'INSERT INTO vaccination_records
                    (child_id, vaccine_id, hospital_id, dose_no, scheduled_date, status, notes)
             VALUES (?,?,?,?,? ,?,?)',
            [$req['child_id'], $req['vaccine_id'], $req['hospital_id'],
             $doseNo, $req['preferred_date'], 'scheduled', 'Booked via appointment request #' . $requestId]
        );

        flash('success', 'Request approved - the hospital now sees the appointment.');
    } elseif ($action === 'reject') {
        execute(
            "UPDATE appointment_requests
                SET status = 'rejected', admin_remark = ?, decided_at = NOW()
              WHERE id = ?",
            [$remark !== '' ? $remark : 'Rejected by administrator', $requestId]
        );
        flash('success', 'Request rejected. The parent has been notified in their dashboard.');
    } else {
        flash('error', 'Unknown action.');
    }
    redirect('/public/admin/requests.php');
}

/* ----------------------------------------------------------
 * List every request (filterable)
 * ---------------------------------------------------------- */
$filter = in_array($_GET['status'] ?? '', ['pending', 'approved', 'rejected', 'cancelled', 'completed'], true)
    ? $_GET['status'] : '';

$sql = "SELECT ar.*, c.name AS child_name, c.date_of_birth, v.name AS vaccine_name,
               h.name AS hospital_name, u.name AS parent_name, u.phone AS parent_phone
          FROM appointment_requests ar
          JOIN children c   ON c.id = ar.child_id
          JOIN vaccines v   ON v.id = ar.vaccine_id
          JOIN hospitals h  ON h.id = ar.hospital_id
          JOIN users u      ON u.id = ar.parent_id";
$params = [];
if ($filter !== '') {
    $sql .= ' WHERE ar.status = ?';
    $params[] = $filter;
}
$sql .= " ORDER BY FIELD(ar.status,'pending','approved','completed','rejected','cancelled'), ar.created_at DESC";

$requests = fetch_all($sql, $params);
$pendingCount = (int) scalar("SELECT COUNT(*) FROM appointment_requests WHERE status = 'pending'");

dashboard_header('Parent requests', 'Requests');
?>

<?php if ($pendingCount > 0): ?>
    <div class="notice">
        <?= icon('info') ?>
        <span><strong><?= $pendingCount ?> request(s) waiting.</strong> Approving a request creates the scheduled
            vaccination record and shares it with the selected hospital.</span>
    </div>
<?php endif; ?>

<div class="filter-bar">
    <div class="field">
        <label for="statusFilter">Status</label>
        <form method="get" action="" style="display:flex;gap:8px">
            <select id="statusFilter" name="status" onchange="this.form.submit()">
                <option value="" <?= $filter === '' ? 'selected' : '' ?>>All statuses</option>
                <option value="pending" <?= $filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="approved" <?= $filter === 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="completed" <?= $filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="rejected" <?= $filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                <option value="cancelled" <?= $filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
        </form>
    </div>
    <div class="field grow">
        <label for="reqSearch">Search</label>
        <div class="search-box">
            <?= icon('search') ?>
            <input type="text" id="reqSearch" data-search-target=".req-row"
                   placeholder="Search child, parent, vaccine or hospital...">
        </div>
    </div>
    <div class="field">
        <label>Showing</label>
        <span class="badge badge-neutral"><?= count($requests) ?> requests</span>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <div>
            <h3>Appointment requests</h3>
            <span class="muted">Raised by parents when booking a hospital</span>
        </div>
    </div>
    <div class="panel-body tight">
        <div class="table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Request</th>
                    <th>Child / guardian</th>
                    <th>Vaccine</th>
                    <th>Hospital</th>
                    <th>Preferred date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$requests): ?>
                    <tr><td colspan="7">
                        <div class="empty"><?= icon('clipboard') ?><strong>No requests found</strong>
                            <span>Parent bookings will appear here for approval.</span></div>
                    </td></tr>
                <?php else: foreach ($requests as $r): ?>
                    <tr class="req-row">
                        <td>
                            <strong>#<?= (int) $r['id'] ?></strong>
                            <span class="cell-sub"><?= e(fmt_date($r['created_at'])) ?></span>
                        </td>
                        <td>
                            <strong><?= e($r['child_name']) ?></strong>
                            <span class="cell-sub"><?= e($r['parent_name']) ?> &middot; <?= e($r['parent_phone']) ?></span>
                        </td>
                        <td><?= e($r['vaccine_name']) ?></td>
                        <td>
                            <?= e($r['hospital_name']) ?>
                            <?php if ($r['message']): ?>
                                <span class="cell-sub"><?= e($r['message']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= e(fmt_date($r['preferred_date'])) ?></td>
                        <td>
                            <?= badge($r['status']) ?>
                            <?php if ($r['admin_remark']): ?>
                                <span class="cell-sub"><?= e($r['admin_remark']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($r['status'] === 'pending'): ?>
                                <div class="row-actions">
                                    <button class="mini-btn ok" data-modal-open="modal-approve-<?= (int) $r['id'] ?>">
                                        <?= icon('check') ?> Approve
                                    </button>
                                    <button class="mini-btn no" data-modal-open="modal-reject-<?= (int) $r['id'] ?>">
                                        <?= icon('x') ?> Reject
                                    </button>
                                </div>
                            <?php else: ?>
                                <span class="muted">Decided</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ===== Approve / reject modals (one per pending request) ===== -->
<?php foreach ($requests as $r): if ($r['status'] !== 'pending') continue; ?>

    <div class="modal" id="modal-approve-<?= (int) $r['id'] ?>">
        <div class="modal-scrim" data-modal-close="modal-approve-<?= (int) $r['id'] ?>"></div>
        <div class="modal-card">
            <div class="modal-head">
                <h3>Approve request #<?= (int) $r['id'] ?></h3>
                <button class="modal-close" data-modal-close="modal-approve-<?= (int) $r['id'] ?>"><?= icon('x') ?></button>
            </div>
            <div class="modal-body">
                <p class="muted" style="margin-bottom:16px">
                    <strong style="color:var(--navy)"><?= e($r['child_name']) ?></strong> will be scheduled for
                    <strong style="color:var(--navy)"><?= e($r['vaccine_name']) ?></strong> at
                    <strong style="color:var(--navy)"><?= e($r['hospital_name']) ?></strong> on
                    <strong style="color:var(--navy)"><?= e(fmt_date($r['preferred_date'])) ?></strong>.
                </p>
                <form method="post" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                    <input type="hidden" name="action" value="approve">
                    <div class="field">
                        <label for="remark-a-<?= (int) $r['id'] ?>">Remark (optional)</label>
                        <input type="text" id="remark-a-<?= (int) $r['id'] ?>" name="remark"
                               placeholder="e.g. Slot confirmed with hospital">
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-primary btn-block" type="submit"><?= icon('check') ?> Confirm approval</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal" id="modal-reject-<?= (int) $r['id'] ?>">
        <div class="modal-scrim" data-modal-close="modal-reject-<?= (int) $r['id'] ?>"></div>
        <div class="modal-card">
            <div class="modal-head">
                <h3>Reject request #<?= (int) $r['id'] ?></h3>
                <button class="modal-close" data-modal-close="modal-reject-<?= (int) $r['id'] ?>"><?= icon('x') ?></button>
            </div>
            <div class="modal-body">
                <p class="muted" style="margin-bottom:16px">
                    Rejecting closes the booking for <strong style="color:var(--navy)"><?= e($r['child_name']) ?></strong>.
                    The reason is stored on the request.
                </p>
                <form method="post" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                    <input type="hidden" name="action" value="reject">
                    <div class="field">
                        <label for="remark-r-<?= (int) $r['id'] ?>">Reason</label>
                        <input type="text" id="remark-r-<?= (int) $r['id'] ?>" name="remark"
                               placeholder="e.g. Vaccine stock unavailable this week">
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-danger btn-block" type="submit"><?= icon('x') ?> Reject request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php endforeach; ?>

<?php dashboard_footer(); ?>
