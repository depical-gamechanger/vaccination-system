<?php
/**
 * ============================================================
 *  Parent - book hospital / request for hospital
 * ============================================================
 *  1. Search the hospital directory.
 *  2. Raise a booking request (goes to the admin for approval).
 * ============================================================
 */

require_once __DIR__ . '/../../src/auth.php';
require_role('parent');

$parentId = (int) current_user()['id'];
$children  = fetch_all('SELECT id, name, date_of_birth FROM children WHERE parent_id = ? ORDER BY name', [$parentId]);

/* Available vaccines only - unavailable ones are hidden from booking. */
$vaccines = fetch_all(
    'SELECT id, name, min_age_months, max_age_months, doses_required
       FROM vaccines WHERE available = 1 ORDER BY name'
);

/* ---------- Raise a booking request ---------- */
if (is_post() && post('form') === 'book') {
    $childId     = (int) post('child_id');
    $vaccineId   = (int) post('vaccine_id');
    $hospitalId  = (int) post('hospital_id');
    $preferred   = post('preferred_date');
    $message     = post('message');

    $child = fetch_one('SELECT * FROM children WHERE id = ? AND parent_id = ?', [$childId, $parentId]);

    if (!$child) {
        flash('error', 'Please select one of your children.');
        redirect('/public/parent/book.php');
    }
    if (!$vaccineId || !$hospitalId || $preferred === '') {
        flash('error', 'Vaccine, hospital and preferred date are all required.');
        redirect('/public/parent/book.php');
    }
    if ($preferred < date('Y-m-d')) {
        flash('error', 'Preferred date cannot be in the past.');
        redirect('/public/parent/book.php');
    }

    $vaccine = fetch_one('SELECT * FROM vaccines WHERE id = ? AND available = 1', [$vaccineId]);
    if (!$vaccine) {
        flash('error', 'Selected vaccine is currently unavailable.');
        redirect('/public/parent/book.php');
    }

    /* Age guidance (warning only - administrator decides finally). */
    $ageMonths = age_in_months($child['date_of_birth']);
    $ageNote = '';
    if ($ageMonths < (int) $vaccine['min_age_months']) {
        $ageNote = ' (child is younger than the recommended minimum age)';
    }

    $dup = fetch_one(
        "SELECT id FROM appointment_requests
          WHERE parent_id = ? AND child_id = ? AND vaccine_id = ? AND status IN ('pending','approved')",
        [$parentId, $childId, $vaccineId]
    );
    if ($dup) {
        flash('error', 'A pending or approved booking already exists for this child and vaccine.');
        redirect('/public/parent/book.php');
    }

    execute(
        'INSERT INTO appointment_requests
                (parent_id, child_id, vaccine_id, hospital_id, preferred_date, message, status)
         VALUES (?,?,?,?,?,?, ?)',
        [$parentId, $childId, $vaccineId, $hospitalId, $preferred,
         trim($message) . $ageNote, 'pending']
    );

    flash('success', 'Request submitted. The administrator will approve it shortly.');
    redirect('/public/parent/book.php');
}

/* ---------- Hospital search (GET) ---------- */
$keyword = trim((string) ($_GET['q'] ?? ''));
$sql  = 'SELECT * FROM hospitals';
$params = [];
if ($keyword !== '') {
    $sql .= ' WHERE name LIKE ? OR location LIKE ? OR address LIKE ?';
    $like = '%' . $keyword . '%';
    $params = [$like, $like, $like];
}
$sql .= ' ORDER BY name ASC';
$hospitalList = fetch_all($sql, $params);

/* Recent requests by this parent. */
$myRequests = fetch_all(
    "SELECT ar.id, ar.status, ar.preferred_date, ar.admin_remark, ar.created_at,
            c.name AS child_name, v.name AS vaccine_name, h.name AS hospital_name
       FROM appointment_requests ar
       JOIN children c  ON c.id = ar.child_id
       JOIN vaccines v  ON v.id = ar.vaccine_id
       JOIN hospitals h ON h.id = ar.hospital_id
      WHERE ar.parent_id = ?
      ORDER BY ar.created_at DESC
      LIMIT 10",
    [$parentId]
);

dashboard_header('Book hospital', 'Book Hospital');
?>

<?php if (!$children): ?>
    <div class="notice">
        <?= icon('info') ?>
        <span><strong>Add a child first.</strong> A booking needs a child profile -
            open <a href="<?= e(APP_URL) ?>/public/parent/children.php">My Children</a> to create one.</span>
    </div>
<?php endif; ?>

<div class="split-equal">
    <!-- ============ Booking form ============ -->
    <div class="panel">
        <div class="panel-head">
            <div>
                <h3>Book a vaccination schedule</h3>
                <span class="muted">Search hospital and book schedule for vaccine dates</span>
            </div>
        </div>
        <div class="panel-body">
            <form method="post" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="book">

                <div class="form-grid">
                    <div class="field span-2">
                        <label for="b_child">Child *</label>
                        <select id="b_child" name="child_id" required>
                            <option value="">Select child...</option>
                            <?php foreach ($children as $c): ?>
                                <option value="<?= (int) $c['id'] ?>">
                                    <?= e($c['name']) ?> (<?= e(age_from($c['date_of_birth'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field span-2">
                        <label for="b_vaccine">Vaccine *</label>
                        <select id="b_vaccine" name="vaccine_id" required>
                            <option value="">Select vaccine...</option>
                            <?php foreach ($vaccines as $v): ?>
                                <option value="<?= (int) $v['id'] ?>">
                                    <?= e($v['name']) ?> (<?= (int) $v['doses_required'] ?> dose plan)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Only vaccines marked "available" by the administrator appear here.</small>
                    </div>

                    <div class="field span-2">
                        <label for="b_hospital">Hospital *</label>
                        <select id="b_hospital" name="hospital_id" required>
                            <option value="">Select hospital...</option>
                            <?php foreach ($hospitalList as $h): ?>
                                <option value="<?= (int) $h['id'] ?>">
                                    <?= e($h['name']) ?> &mdash; <?= e($h['location']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="b_date">Preferred date *</label>
                        <input type="date" id="b_date" name="preferred_date" required min="<?= e(date('Y-m-d')) ?>">
                    </div>

                    <div class="field">
                        <label for="b_msg">Note for admin</label>
                        <input type="text" id="b_msg" name="message" placeholder="Optional message">
                    </div>
                </div>

                <div class="form-actions">
                    <button class="btn btn-primary btn-block" type="submit" <?= $children ? '' : 'disabled' ?>>
                        <?= icon('calendar') ?> Submit booking request
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============ Hospital search results ============ -->
    <div class="panel">
        <div class="panel-head">
            <div>
                <h3>Search hospitals</h3>
                <span class="muted">Registered partners in the network</span>
            </div>
        </div>
        <div class="panel-body">
            <form class="filter-bar" method="get" action="" style="margin-bottom:16px;box-shadow:none">
                <div class="field grow" style="min-width:0">
                    <div class="search-box">
                        <?= icon('search') ?>
                        <input type="text" name="q" value="<?= e($keyword) ?>"
                               placeholder="Search by name, city or address...">
                    </div>
                </div>
                <button class="btn btn-dark btn-sm" type="submit">Search</button>
            </form>

            <?php if (!$hospitalList): ?>
                <div class="empty"><?= icon('hospital') ?><strong>No hospital matches</strong>
                    <span>Try another keyword - or the administrator has not added hospitals yet.</span></div>
            <?php else: ?>
                <div class="timeline">
                    <?php foreach ($hospitalList as $h): ?>
                        <div class="tl-item">
                            <span class="hv-ico navy"><?= icon('hospital') ?></span>
                            <div class="tl-body">
                                <strong><?= e($h['name']) ?></strong>
                                <p><?= e($h['address']) ?> &middot; <?= e($h['phone']) ?></p>
                            </div>
                            <span class="badge badge-success">Open</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ============ My booking requests ============ -->
<div class="panel">
    <div class="panel-head">
        <div>
            <h3>My booking requests</h3>
            <span class="muted">Track approval status of every request</span>
        </div>
    </div>
    <div class="panel-body tight">
        <div class="table-wrap">
            <table class="data">
                <thead>
                <tr><th>Request</th><th>Child / vaccine</th><th>Hospital</th><th>Preferred date</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php if (!$myRequests): ?>
                    <tr><td colspan="5">
                        <div class="empty"><?= icon('clipboard') ?><strong>No requests yet</strong>
                            <span>Use the form above to book your first appointment.</span></div>
                    </td></tr>
                <?php else: foreach ($myRequests as $r): ?>
                    <tr>
                        <td>
                            <strong>#<?= (int) $r['id'] ?></strong>
                            <span class="cell-sub"><?= e(fmt_date($r['created_at'])) ?></span>
                        </td>
                        <td>
                            <strong><?= e($r['child_name']) ?></strong>
                            <span class="cell-sub"><?= e($r['vaccine_name']) ?></span>
                        </td>
                        <td><?= e($r['hospital_name']) ?></td>
                        <td><?= e(fmt_date($r['preferred_date'])) ?></td>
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

<?php dashboard_footer(); ?>
