<?php
/**
 * ============================================================
 *  Hospital - receive appointments & update vaccine status
 * ============================================================
 *  Once the administrator approves a parent request, the
 *  hospital marks each dose as Vaccinated / Not vaccinated.
 *  Marking vaccinated also completes the booking request and
 *  writes the given date on the vaccination record.
 * ============================================================
 */

require_once __DIR__ . '/../../src/auth.php';
require_role('hospital');

$hospital = current_hospital();
if (!$hospital) {
    flash('error', 'Hospital profile not found.');
    redirect('/public/logout.php');
}
$hid = (int) $hospital['id'];

/* ----------------------------------------------------------
 * Update vaccination status (vaccinated / not)
 * ---------------------------------------------------------- */
if (is_post() && post('form') === 'status') {
    $requestId = (int) post('request_id');
    $outcome   = post('outcome'); // 'vaccinated' | 'not_vaccinated'
    $notes     = post('notes');

    $req = fetch_one(
        'SELECT * FROM appointment_requests WHERE id = ? AND hospital_id = ?',
        [$requestId, $hid]
    );

    if (!$req) {
        flash('error', 'Appointment not found in your hospital list.');
        redirect('/public/hospital/appointments.php');
    }
    if (!in_array($req['status'], ['approved', 'completed'], true)) {
        flash('error', 'Only approved appointments can be updated.');
        redirect('/public/hospital/appointments.php');
    }

    if ($outcome === 'vaccinated') {
        /* Close the booking and stamp the dose record. */
        execute(
            "UPDATE appointment_requests SET status = 'completed' WHERE id = ?",
            [$requestId]
        );
        execute(
            "UPDATE vaccination_records
                SET status = 'vaccinated', given_date = CURDATE(), notes = ?
              WHERE child_id = ? AND vaccine_id = ? AND hospital_id = ? AND status = 'scheduled'
              LIMIT 1",
            [$notes ?: 'Vaccinated at ' . $hospital['name'], $req['child_id'], $req['vaccine_id'], $hid]
        );
        flash('success', 'Status updated to Vaccinated. The parent and administrator are notified.');
    } else {
        /* Not vaccinated - reopen for admin attention. */
        execute(
            "UPDATE appointment_requests SET status = 'approved', admin_remark = ? WHERE id = ?",
            ['Not vaccinated: ' . ($notes ?: 'dose not administered'), $requestId]
        );
        execute(
            "UPDATE vaccination_records
                SET status = 'missed', notes = ?
              WHERE child_id = ? AND vaccine_id = ? AND hospital_id = ? AND status = 'scheduled'
              LIMIT 1",
            [$notes ?: 'Dose not administered at visit', $req['child_id'], $req['vaccine_id'], $hid]
        );
        flash('success', 'Marked as not vaccinated. The record has been flagged as missed.');
    }
    redirect('/public/hospital/appointments.php');
}

/* ----------------------------------------------------------
 * Appointment list
 * ---------------------------------------------------------- */
$filter = in_array($_GET['status'] ?? '', ['approved', 'completed'], true) ? $_GET['status'] : '';

$sql = "SELECT ar.*, c.name AS child_name, c.date_of_birth, c.gender,
               v.name AS vaccine_name, v.doses_required,
               u.name AS parent_name, u.phone AS parent_phone,
               (SELECT vr.id FROM vaccination_records vr
                 WHERE vr.child_id = ar.child_id AND vr.vaccine_id = ar.vaccine_id
                   AND vr.hospital_id = ar.hospital_id AND vr.status IN ('scheduled','vaccinated')
                 ORDER BY vr.id DESC LIMIT 1) AS record_id
          FROM appointment_requests ar
          JOIN children c ON c.id = ar.child_id
          JOIN vaccines v ON v.id = ar.vaccine_id
          JOIN users u    ON u.id = ar.parent_id
         WHERE ar.hospital_id = ?";
$params = [$hid];
if ($filter !== '') {
    $sql .= ' AND ar.status = ?';
    $params[] = $filter;
}
$sql .= " ORDER BY FIELD(ar.status,'approved','completed','pending'), ar.preferred_date ASC";

$appointments = fetch_all($sql, $params);

dashboard_header('Appointments', 'Appointments');
?>

<div class="filter-bar">
    <div class="field">
        <label for="appStatus">Show</label>
        <form method="get" action="" style="display:flex;gap:8px">
            <select id="appStatus" name="status" onchange="this.form.submit()">
                <option value="" <?= $filter === '' ? 'selected' : '' ?>>All appointments</option>
                <option value="approved" <?= $filter === 'approved' ? 'selected' : '' ?>>Awaiting visit</option>
                <option value="completed" <?= $filter === 'completed' ? 'selected' : '' ?>>Completed</option>
            </select>
        </form>
    </div>
    <div class="field grow">
        <label for="appSearch">Search</label>
        <div class="search-box">
            <?= icon('search') ?>
            <input type="text" id="appSearch" data-search-target=".app-row"
                   placeholder="Search child, guardian or vaccine...">
        </div>
    </div>
    <div class="field">
        <label>Visible</label>
        <span class="badge badge-neutral"><?= count($appointments) ?> appointments</span>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <div>
            <h3>Appointment list</h3>
            <span class="muted">Update the vaccine status once the child is vaccinated or not</span>
        </div>
    </div>
    <div class="panel-body tight">
        <div class="table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Appointment</th>
                    <th>Child</th>
                    <th>Vaccine</th>
                    <th>Guardian</th>
                    <th>Visit date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$appointments): ?>
                    <tr><td colspan="7">
                        <div class="empty"><?= icon('clipboard') ?><strong>No appointments</strong>
                            <span>Approved parent bookings for your hospital will show up here.</span></div>
                    </td></tr>
                <?php else: foreach ($appointments as $a): ?>
                    <tr class="app-row">
                        <td>
                            <strong>#<?= (int) $a['id'] ?></strong>
                            <span class="cell-sub">Raised <?= e(fmt_date($a['created_at'])) ?></span>
                        </td>
                        <td>
                            <strong><?= e($a['child_name']) ?></strong>
                            <span class="cell-sub"><?= e($a['gender']) ?> &middot; <?= e(age_from($a['date_of_birth'])) ?></span>
                        </td>
                        <td>
                            <?= e($a['vaccine_name']) ?>
                            <span class="cell-sub">Dose plan: <?= (int) $a['doses_required'] ?></span>
                        </td>
                        <td>
                            <?= e($a['parent_name']) ?>
                            <span class="cell-sub"><?= e($a['parent_phone']) ?></span>
                        </td>
                        <td><strong><?= e(fmt_date($a['preferred_date'])) ?></strong></td>
                        <td>
                            <?= badge($a['status']) ?>
                            <?php if ($a['admin_remark']): ?>
                                <span class="cell-sub"><?= e($a['admin_remark']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="mini-btn ok" data-modal-open="modal-status-<?= (int) $a['id'] ?>">
                                <?= icon('syringe') ?> Update status
                            </button>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ===== Status update modals ===== -->
<?php foreach ($appointments as $a): ?>
    <div class="modal" id="modal-status-<?= (int) $a['id'] ?>">
        <div class="modal-scrim" data-modal-close="modal-status-<?= (int) $a['id'] ?>"></div>
        <div class="modal-card">
            <div class="modal-head">
                <h3>Update vaccine status &mdash; #<?= (int) $a['id'] ?></h3>
                <button class="modal-close" data-modal-close="modal-status-<?= (int) $a['id'] ?>"><?= icon('x') ?></button>
            </div>
            <div class="modal-body">
                <dl class="dl" style="margin-bottom:16px">
                    <div class="dl-row"><dt>Child</dt><dd><?= e($a['child_name']) ?></dd></div>
                    <div class="dl-row"><dt>Vaccine</dt><dd><?= e($a['vaccine_name']) ?></dd></div>
                    <div class="dl-row"><dt>Visit date</dt><dd><?= e(fmt_date($a['preferred_date'])) ?></dd></div>
                    <div class="dl-row"><dt>Guardian</dt><dd><?= e($a['parent_name']) ?> &middot; <?= e($a['parent_phone']) ?></dd></div>
                </dl>

                <form method="post" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form" value="status">
                    <input type="hidden" name="request_id" value="<?= (int) $a['id'] ?>">

                    <div class="field" style="margin-bottom:14px">
                        <label for="outcome_<?= (int) $a['id'] ?>">Vaccination result *</label>
                        <select id="outcome_<?= (int) $a['id'] ?>" name="outcome" required>
                            <option value="vaccinated">Vaccinated - dose administered</option>
                            <option value="not_vaccinated">Not vaccinated - dose not given</option>
                        </select>
                    </div>
                    <div class="field" style="margin-bottom:18px">
                        <label for="notes_<?= (int) $a['id'] ?>">Notes</label>
                        <input type="text" id="notes_<?= (int) $a['id'] ?>" name="notes"
                               placeholder="e.g. cold chain maintained, slight fever advised">
                    </div>

                    <div class="btn-row">
                        <button class="btn btn-primary" style="flex:1" type="submit"><?= icon('check') ?> Save status</button>
                        <button class="btn btn-ghost" type="button" data-modal-close="modal-status-<?= (int) $a['id'] ?>">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php dashboard_footer(); ?>
