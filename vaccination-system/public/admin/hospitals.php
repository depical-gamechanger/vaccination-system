<?php
/**
 * ============================================================
 *  Admin - hospital directory (add / update / delete / list)
 * ============================================================
 */

require_once __DIR__ . '/../../src/auth.php';
require_role('admin');

/* ----------------------------------------------------------
 * Create a hospital (optionally linked to a login account)
 * ---------------------------------------------------------- */
if (is_post() && post('form') === 'create') {
    $name     = post('name');
    $address  = post('address');
    $location = post('location');
    $phone    = post('phone');
    $email    = strtolower(post('email'));

    if ($name === '' || $address === '' || $location === '' || $phone === '') {
        flash('error', 'Name, address, location and phone are required.');
        redirect('/public/admin/hospitals.php');
    }

    execute(
        'INSERT INTO hospitals (user_id, name, address, location, phone, email) VALUES (?,?,?,?,?,?)',
        [null, $name, $address, $location, $phone, $email ?: null]
    );
    flash('success', 'Hospital "' . $name . '" added to the directory.');
    redirect('/public/admin/hospitals.php');
}

/* ----------------------------------------------------------
 * Update hospital profile
 * ---------------------------------------------------------- */
if (is_post() && post('form') === 'update') {
    $id       = (int) post('id');
    $name     = post('name');
    $address  = post('address');
    $location = post('location');
    $phone    = post('phone');
    $email    = strtolower(post('email'));

    if ($name === '' || $address === '' || $location === '' || $phone === '') {
        flash('error', 'Name, address, location and phone are required.');
        redirect('/public/admin/hospitals.php');
    }

    $done = execute(
        'UPDATE hospitals SET name = ?, address = ?, location = ?, phone = ?, email = ? WHERE id = ?',
        [$name, $address, $location, $phone, $email ?: null, $id]
    );
    flash($done ? 'success' : 'error', $done ? 'Hospital details updated.' : 'Hospital not found.');
    redirect('/public/admin/hospitals.php');
}

/* ----------------------------------------------------------
 * Delete hospital (blocked when bookings exist)
 * ---------------------------------------------------------- */
if (is_post() && post('form') === 'delete') {
    $id = (int) post('id');
    $linked = (int) scalar('SELECT COUNT(*) FROM appointment_requests WHERE hospital_id = ?', [$id]);

    if ($linked > 0) {
        flash('error', 'This hospital has ' . $linked . ' booking record(s) and cannot be deleted.');
    } else {
        $hospital = fetch_one('SELECT user_id FROM hospitals WHERE id = ?', [$id]);
        execute('DELETE FROM hospitals WHERE id = ?', [$id]);
        if ($hospital && $hospital['user_id']) {
            execute('DELETE FROM users WHERE id = ? AND role = ?', [(int) $hospital['user_id'], 'hospital']);
        }
        flash('success', 'Hospital removed from the directory.');
    }
    redirect('/public/admin/hospitals.php');
}

$hospitals = fetch_all(
    'SELECT h.*,
            (SELECT COUNT(*) FROM appointment_requests ar WHERE ar.hospital_id = h.id) AS bookings,
            (SELECT COUNT(*) FROM vaccination_records vr WHERE vr.hospital_id = h.id) AS doses
       FROM hospitals h
      ORDER BY h.name ASC'
);

dashboard_header('Hospitals', 'Hospitals');
?>

<div class="filter-bar">
    <div class="field grow">
        <label for="hospSearch">Search directory</label>
        <div class="search-box">
            <?= icon('search') ?>
            <input type="text" id="hospSearch" data-search-target=".hosp-row"
                   placeholder="Search by hospital name, city or phone...">
        </div>
    </div>
    <div class="field">
        <label>Directory size</label>
        <span class="badge badge-neutral"><?= count($hospitals) ?> hospitals</span>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <div>
            <h3>List of hospitals</h3>
            <span class="muted">Update contact details or remove inactive hospitals</span>
        </div>
        <button class="btn btn-dark" data-modal-open="modal-add-hospital"><?= icon('plus') ?> Add hospital</button>
    </div>
    <div class="panel-body tight">
        <div class="table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Hospital</th>
                    <th>Location</th>
                    <th>Contact</th>
                    <th>Bookings</th>
                    <th>Doses given</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$hospitals): ?>
                    <tr><td colspan="6">
                        <div class="empty"><?= icon('hospital') ?><strong>No hospitals registered</strong>
                            <span>Add the first hospital to start accepting bookings.</span></div>
                    </td></tr>
                <?php else: foreach ($hospitals as $h): ?>
                    <tr class="hosp-row">
                        <td>
                            <strong><?= e($h['name']) ?></strong>
                            <span class="cell-sub"><?= e($h['address']) ?></span>
                        </td>
                        <td><?= e($h['location']) ?></td>
                        <td>
                            <?= e($h['phone']) ?>
                            <?php if ($h['email']): ?>
                                <span class="cell-sub"><?= e($h['email']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-neutral"><?= (int) $h['bookings'] ?></span></td>
                        <td><span class="badge badge-success"><?= (int) $h['doses'] ?></span></td>
                        <td>
                            <div class="row-actions">
                                <button class="mini-btn" data-modal-open="modal-edit-hospital-<?= (int) $h['id'] ?>">
                                    <?= icon('edit') ?> Edit
                                </button>
                                <form method="post" action="" style="display:inline"
                                      data-confirm="Delete <?= e($h['name']) ?>?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="form" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $h['id'] ?>">
                                    <button class="mini-btn no" type="submit"><?= icon('trash') ?> Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ===== Add hospital modal ===== -->
<div class="modal" id="modal-add-hospital">
    <div class="modal-scrim" data-modal-close="modal-add-hospital"></div>
    <div class="modal-card">
        <div class="modal-head">
            <h3>Add hospital</h3>
            <button class="modal-close" data-modal-close="modal-add-hospital"><?= icon('x') ?></button>
        </div>
        <div class="modal-body">
            <form method="post" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="create">
                <div class="form-grid">
                    <div class="field span-2">
                        <label for="nh_name">Hospital name *</label>
                        <input type="text" id="nh_name" name="name" required placeholder="e.g. Aga Khan Hospital">
                    </div>
                    <div class="field span-2">
                        <label for="nh_address">Full address *</label>
                        <input type="text" id="nh_address" name="address" required placeholder="Street, area, city">
                    </div>
                    <div class="field">
                        <label for="nh_location">City / location *</label>
                        <input type="text" id="nh_location" name="location" required placeholder="Karachi">
                    </div>
                    <div class="field">
                        <label for="nh_phone">Phone *</label>
                        <input type="text" id="nh_phone" name="phone" required placeholder="021-XXXXXXX">
                    </div>
                    <div class="field span-2">
                        <label for="nh_email">Email</label>
                        <input type="email" id="nh_email" name="email" placeholder="info@hospital.pk">
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary btn-block" type="submit"><?= icon('plus') ?> Add hospital</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ===== Edit hospital modals ===== -->
<?php foreach ($hospitals as $h): ?>
    <div class="modal" id="modal-edit-hospital-<?= (int) $h['id'] ?>">
        <div class="modal-scrim" data-modal-close="modal-edit-hospital-<?= (int) $h['id'] ?>"></div>
        <div class="modal-card">
            <div class="modal-head">
                <h3>Edit hospital</h3>
                <button class="modal-close" data-modal-close="modal-edit-hospital-<?= (int) $h['id'] ?>"><?= icon('x') ?></button>
            </div>
            <div class="modal-body">
                <form method="post" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form" value="update">
                    <input type="hidden" name="id" value="<?= (int) $h['id'] ?>">
                    <div class="form-grid">
                        <div class="field span-2">
                            <label for="eh_name_<?= (int) $h['id'] ?>">Hospital name *</label>
                            <input type="text" id="eh_name_<?= (int) $h['id'] ?>" name="name" required
                                   value="<?= e($h['name']) ?>">
                        </div>
                        <div class="field span-2">
                            <label for="eh_address_<?= (int) $h['id'] ?>">Full address *</label>
                            <input type="text" id="eh_address_<?= (int) $h['id'] ?>" name="address" required
                                   value="<?= e($h['address']) ?>">
                        </div>
                        <div class="field">
                            <label for="eh_loc_<?= (int) $h['id'] ?>">City / location *</label>
                            <input type="text" id="eh_loc_<?= (int) $h['id'] ?>" name="location" required
                                   value="<?= e($h['location']) ?>">
                        </div>
                        <div class="field">
                            <label for="eh_phone_<?= (int) $h['id'] ?>">Phone *</label>
                            <input type="text" id="eh_phone_<?= (int) $h['id'] ?>" name="phone" required
                                   value="<?= e($h['phone']) ?>">
                        </div>
                        <div class="field span-2">
                            <label for="eh_email_<?= (int) $h['id'] ?>">Email</label>
                            <input type="email" id="eh_email_<?= (int) $h['id'] ?>" name="email"
                                   value="<?= e($h['email'] ?? '') ?>">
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
