<?php
/**
 * ============================================================
 *  Parent - details of child (create / update / delete)
 * ============================================================
 */

require_once __DIR__ . '/../../src/auth.php';
require_role('parent');

$parentId = (int) current_user()['id'];

/* ---------- Create child ---------- */
if (is_post() && post('form') === 'create') {
    $name   = post('name');
    $dob    = post('date_of_birth');
    $gender = in_array(post('gender'), ['Male', 'Female', 'Other'], true) ? post('gender') : 'Male';
    $weight = post('birth_weight');
    $address = post('address');

    if ($name === '' || $dob === '') {
        flash('error', 'Child name and date of birth are required.');
    } elseif (strtotime($dob) > time()) {
        flash('error', 'Date of birth cannot be in the future.');
    } else {
        execute(
            'INSERT INTO children (parent_id, name, date_of_birth, gender, birth_weight, address) VALUES (?,?,?,?,?,?)',
            [$parentId, $name, $dob, $gender, $weight ?: null, $address ?: current_user()['address']]
        );
        flash('success', 'Child "' . $name . '" added successfully.');
    }
    redirect('/public/parent/children.php');
}

/* ---------- Update child ---------- */
if (is_post() && post('form') === 'update') {
    $id     = (int) post('id');
    $name   = post('name');
    $dob    = post('date_of_birth');
    $gender = in_array(post('gender'), ['Male', 'Female', 'Other'], true) ? post('gender') : 'Male';
    $weight = post('birth_weight');
    $address = post('address');

    if ($name === '' || $dob === '') {
        flash('error', 'Child name and date of birth are required.');
    } else {
        $done = execute(
            'UPDATE children SET name = ?, date_of_birth = ?, gender = ?, birth_weight = ?, address = ?
              WHERE id = ? AND parent_id = ?',
            [$name, $dob, $gender, $weight ?: null, $address ?: null, $id, $parentId]
        );
        flash($done ? 'success' : 'error', $done ? 'Child details updated.' : 'Record not found.');
    }
    redirect('/public/parent/children.php');
}

/* ---------- Delete child ---------- */
if (is_post() && post('form') === 'delete') {
    $id = (int) post('id');
    $hasDoses = (int) scalar(
        'SELECT (SELECT COUNT(*) FROM vaccination_records WHERE child_id = ?)
              + (SELECT COUNT(*) FROM appointment_requests WHERE child_id = ?)',
        [$id, $id]
    );

    if ($hasDoses > 0) {
        flash('error', 'This child has vaccination records and cannot be deleted. Contact the administrator.');
    } else {
        $done = execute('DELETE FROM children WHERE id = ? AND parent_id = ?', [$id, $parentId]);
        flash($done ? 'success' : 'error', $done ? 'Child profile removed.' : 'Record not found.');
    }
    redirect('/public/parent/children.php');
}

$children = fetch_all(
    'SELECT c.*,
            (SELECT COUNT(*) FROM vaccination_records vr WHERE vr.child_id = c.id AND vr.status = ' . "'vaccinated'" . ') AS doses_done,
            (SELECT MIN(vr.scheduled_date) FROM vaccination_records vr
              WHERE vr.child_id = c.id AND vr.status = ' . "'scheduled'" . ') AS next_date
       FROM children c
      WHERE c.parent_id = ?
      ORDER BY c.date_of_birth ASC',
    [$parentId]
);

dashboard_header('My children', 'My Children');
?>

<div class="section-head" style="margin-bottom:4px">
    <div>
        <h2>Details of child</h2>
        <p class="muted">Update and maintain the child details of vaccination.</p>
    </div>
    <button class="btn btn-dark" data-modal-open="modal-add-child"><?= icon('plus') ?> Add child</button>
</div>

<div class="grid-2">
    <?php if (!$children): ?>
        <div class="panel" style="grid-column:1/-1">
            <div class="empty"><?= icon('child') ?><strong>No children added yet</strong>
                <span>Add your first child to start tracking vaccinations.</span></div>
        </div>
    <?php else: foreach ($children as $c): ?>
        <div class="panel">
            <div class="panel-head">
                <div style="display:flex;gap:12px;align-items:center">
                    <span class="avatar"><?= e(strtoupper(substr($c['name'], 0, 1))) ?></span>
                    <div>
                        <h3><?= e($c['name']) ?></h3>
                        <span class="muted"><?= e($c['gender']) ?> &middot; <?= e(age_from($c['date_of_birth'])) ?> old</span>
                    </div>
                </div>
                <div class="row-actions">
                    <button class="mini-btn" data-modal-open="modal-edit-child-<?= (int) $c['id'] ?>"><?= icon('edit') ?> Edit</button>
                    <form method="post" action="" style="display:inline"
                          data-confirm="Remove <?= e($c['name']) ?> from your account?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="form" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <button class="mini-btn no" type="submit"><?= icon('trash') ?> Delete</button>
                    </form>
                </div>
            </div>
            <div class="panel-body">
                <dl class="dl">
                    <div class="dl-row"><dt>Date of birth</dt><dd><?= e(fmt_date($c['date_of_birth'])) ?></dd></div>
                    <div class="dl-row"><dt>Birth weight</dt><dd><?= $c['birth_weight'] ? e($c['birth_weight']) : 'Not recorded' ?></dd></div>
                    <div class="dl-row"><dt>Vaccines taken</dt><dd><span class="badge badge-success"><?= (int) $c['doses_done'] ?> doses</span></dd></div>
                    <div class="dl-row"><dt>Next vaccination</dt><dd><?= $c['next_date'] ? e(fmt_date($c['next_date'])) : 'Not scheduled' ?></dd></div>
                    <div class="dl-row"><dt>Address</dt><dd><?= $c['address'] ? e($c['address']) : '-' ?></dd></div>
                </dl>
            </div>
        </div>
    <?php endforeach; endif; ?>
</div>

<!-- ===== Add child modal ===== -->
<div class="modal" id="modal-add-child">
    <div class="modal-scrim" data-modal-close="modal-add-child"></div>
    <div class="modal-card">
        <div class="modal-head">
            <h3 data-modal-title>Add child</h3>
            <button class="modal-close" data-modal-close="modal-add-child"><?= icon('x') ?></button>
        </div>
        <div class="modal-body">
            <form method="post" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="create">
                <div class="form-grid">
                    <div class="field span-2">
                        <label for="c_name">Child name *</label>
                        <input type="text" id="c_name" name="name" required placeholder="Full name">
                    </div>
                    <div class="field">
                        <label for="c_dob">Date of birth *</label>
                        <input type="date" id="c_dob" name="date_of_birth" required>
                    </div>
                    <div class="field">
                        <label for="c_gender">Gender *</label>
                        <select id="c_gender" name="gender">
                            <option>Male</option><option>Female</option><option>Other</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="c_weight">Birth weight</label>
                        <input type="text" id="c_weight" name="birth_weight" placeholder="e.g. 3.2 kg">
                    </div>
                    <div class="field">
                        <label for="c_address">Address</label>
                        <input type="text" id="c_address" name="address" placeholder="House, street, city">
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary btn-block" type="submit"><?= icon('plus') ?> Add child</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ===== Edit child modals ===== -->
<?php foreach ($children as $c): ?>
    <div class="modal" id="modal-edit-child-<?= (int) $c['id'] ?>">
        <div class="modal-scrim" data-modal-close="modal-edit-child-<?= (int) $c['id'] ?>"></div>
        <div class="modal-card">
            <div class="modal-head">
                <h3>Edit child details</h3>
                <button class="modal-close" data-modal-close="modal-edit-child-<?= (int) $c['id'] ?>"><?= icon('x') ?></button>
            </div>
            <div class="modal-body">
                <form method="post" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form" value="update">
                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                    <div class="form-grid">
                        <div class="field span-2">
                            <label for="ec_name_<?= (int) $c['id'] ?>">Child name *</label>
                            <input type="text" id="ec_name_<?= (int) $c['id'] ?>" name="name" required
                                   value="<?= e($c['name']) ?>">
                        </div>
                        <div class="field">
                            <label for="ec_dob_<?= (int) $c['id'] ?>">Date of birth *</label>
                            <input type="date" id="ec_dob_<?= (int) $c['id'] ?>" name="date_of_birth" required
                                   value="<?= e($c['date_of_birth']) ?>">
                        </div>
                        <div class="field">
                            <label for="ec_gender_<?= (int) $c['id'] ?>">Gender</label>
                            <select id="ec_gender_<?= (int) $c['id'] ?>" name="gender">
                                <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                                    <option <?= $c['gender'] === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="ec_weight_<?= (int) $c['id'] ?>">Birth weight</label>
                            <input type="text" id="ec_weight_<?= (int) $c['id'] ?>" name="birth_weight"
                                   value="<?= e($c['birth_weight'] ?? '') ?>" placeholder="e.g. 3.2 kg">
                        </div>
                        <div class="field">
                            <label for="ec_addr_<?= (int) $c['id'] ?>">Address</label>
                            <input type="text" id="ec_addr_<?= (int) $c['id'] ?>" name="address"
                                   value="<?= e($c['address'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-primary btn-block" type="submit"><?= icon('check') ?> Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php dashboard_footer(); ?>
