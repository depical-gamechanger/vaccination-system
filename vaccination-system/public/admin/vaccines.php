<?php
/**
 * ============================================================
 *  Admin - vaccine catalogue & availability
 * ============================================================
 *  Add / edit vaccines and flip availability (available or
 *  unavailable) which parents see while booking.
 * ============================================================
 */

require_once __DIR__ . '/../../src/auth.php';
require_role('admin');

/* ----------------------------------------------------------
 * Create / update a vaccine
 * ---------------------------------------------------------- */
if (is_post() && post('form') === 'vaccine') {
    $id     = (int) post('id');
    $name   = post('name');
    $desc   = post('description');
    $minAge = max(0, (int) post('min_age_months'));
    $maxAge = max($minAge, (int) post('max_age_months'));
    $doses  = max(1, (int) post('doses_required'));
    $avail  = $_POST['available'] ?? '0' ? 1 : 0;

    if ($name === '') {
        flash('error', 'Vaccine name is required.');
        redirect('/public/admin/vaccines.php');
    }

    if ($id > 0) {
        execute(
            'UPDATE vaccines SET name = ?, description = ?, min_age_months = ?, max_age_months = ?,
                    doses_required = ?, available = ? WHERE id = ?',
            [$name, $desc, $minAge, $maxAge, $doses, $avail, $id]
        );
        flash('success', 'Vaccine "' . $name . '" updated.');
    } else {
        if (fetch_one('SELECT id FROM vaccines WHERE name = ?', [$name])) {
            flash('error', 'A vaccine with this name already exists.');
            redirect('/public/admin/vaccines.php');
        }
        execute(
            'INSERT INTO vaccines (name, description, min_age_months, max_age_months, doses_required, available)
             VALUES (?,?,?,?,?,?)',
            [$name, $desc, $minAge, $maxAge, $doses, $avail]
        );
        flash('success', 'Vaccine "' . $name . '" added to the catalogue.');
    }
    redirect('/public/admin/vaccines.php');
}

/* ----------------------------------------------------------
 * Toggle availability
 * ---------------------------------------------------------- */
if (is_post() && post('form') === 'toggle') {
    $id = (int) post('id');
    $vaccine = fetch_one('SELECT name, available FROM vaccines WHERE id = ?', [$id]);
    if ($vaccine) {
        $newState = $vaccine['available'] ? 0 : 1;
        execute('UPDATE vaccines SET available = ? WHERE id = ?', [$newState, $id]);
        flash('success', $vaccine['name'] . ' is now ' . ($newState ? 'available' : 'unavailable') . '.');
    } else {
        flash('error', 'Vaccine not found.');
    }
    redirect('/public/admin/vaccines.php');
}

/* ----------------------------------------------------------
 * Delete a vaccine
 * ---------------------------------------------------------- */
if (is_post() && post('form') === 'delete') {
    $id = (int) post('id');
    $inUse = (int) scalar(
        'SELECT (SELECT COUNT(*) FROM vaccination_records WHERE vaccine_id = ?)
              + (SELECT COUNT(*) FROM appointment_requests WHERE vaccine_id = ?)',
        [$id, $id]
    );
    if ($inUse > 0) {
        flash('error', 'This vaccine is linked to existing records and cannot be deleted. Mark it unavailable instead.');
    } else {
        execute('DELETE FROM vaccines WHERE id = ?', [$id]);
        flash('success', 'Vaccine removed from the catalogue.');
    }
    redirect('/public/admin/vaccines.php');
}

$vaccines = fetch_all(
    'SELECT v.*,
            (SELECT COUNT(*) FROM vaccination_records vr WHERE vr.vaccine_id = v.id) AS uses
       FROM vaccines v
      ORDER BY v.name ASC'
);

$availableCount = (int) scalar('SELECT COUNT(*) FROM vaccines WHERE available = 1');
$unavailableCount = count($vaccines) - $availableCount;

dashboard_header('Vaccine list', 'Vaccines');
?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="hv-ico teal"><?= icon('syringe') ?></span>
        <div>
            <div class="stat-num"><?= count($vaccines) ?></div>
            <div class="stat-label">Total vaccines</div>
            <div class="stat-hint"><?= icon('arrow') ?> In catalogue</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico sky"><?= icon('check') ?></span>
        <div>
            <div class="stat-num"><?= $availableCount ?></div>
            <div class="stat-label">Available</div>
            <div class="stat-hint"><?= icon('check') ?> Bookable by parents</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico amber"><?= icon('x') ?></span>
        <div>
            <div class="stat-num"><?= $unavailableCount ?></div>
            <div class="stat-label">Unavailable</div>
            <div class="stat-hint"><?= icon('clock') ?> Hidden from booking</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="hv-ico navy"><?= icon('clipboard') ?></span>
        <div>
            <div class="stat-num"><?= (int) scalar('SELECT COALESCE(SUM(uses), 0) FROM (SELECT (SELECT COUNT(*) FROM vaccination_records vr WHERE vr.vaccine_id = v.id) AS uses FROM vaccines v) t') ?></div>
            <div class="stat-label">Record entries</div>
            <div class="stat-hint"><?= icon('chart') ?> Across all children</div>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <div>
            <h3>Vaccine list</h3>
            <span class="muted">Availability controls what parents can book</span>
        </div>
        <button class="btn btn-dark" data-modal-open="modal-vaccine"><?= icon('plus') ?> Add vaccine</button>
    </div>
    <div class="panel-body tight">
        <div class="table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Vaccine</th>
                    <th>Age window</th>
                    <th>Doses</th>
                    <th>Records</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$vaccines): ?>
                    <tr><td colspan="6">
                        <div class="empty"><?= icon('syringe') ?><strong>No vaccines yet</strong>
                            <span>Use "Add vaccine" to build the catalogue.</span></div>
                    </td></tr>
                <?php else: foreach ($vaccines as $v): ?>
                    <tr>
                        <td>
                            <strong><?= e($v['name']) ?></strong>
                            <?php if ($v['description']): ?>
                                <span class="cell-sub"><?= e($v['description']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= (int) $v['min_age_months'] ?>m &ndash; <?= (int) $v['max_age_months'] ?>m</td>
                        <td><?= (int) $v['doses_required'] ?></td>
                        <td><span class="badge badge-neutral"><?= (int) $v['uses'] ?> rows</span></td>
                        <td><?= $v['available'] ? '<span class="badge badge-success">Available</span>' : '<span class="badge badge-danger">Unavailable</span>' ?></td>
                        <td>
                            <div class="row-actions">
                                <form method="post" action="" style="display:inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="form" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                                    <button class="mini-btn" type="submit">
                                        <?= icon($v['available'] ? 'x' : 'check') ?>
                                        <?= $v['available'] ? 'Mark out' : 'Mark in' ?>
                                    </button>
                                </form>
                                <button class="mini-btn" data-modal-open="modal-vaccine-<?= (int) $v['id'] ?>"><?= icon('edit') ?> Edit</button>
                                <form method="post" action="" style="display:inline"
                                      data-confirm="Delete <?= e($v['name']) ?>? This cannot be undone.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="form" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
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

<!-- ===== Add vaccine modal ===== -->
<div class="modal" id="modal-vaccine">
    <div class="modal-scrim" data-modal-close="modal-vaccine"></div>
    <div class="modal-card">
        <div class="modal-head">
            <h3>Add new vaccine</h3>
            <button class="modal-close" data-modal-close="modal-vaccine"><?= icon('x') ?></button>
        </div>
        <div class="modal-body">
            <form method="post" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="vaccine">
                <input type="hidden" name="id" value="0">
                <div class="form-grid">
                    <div class="field span-2">
                        <label for="v_name">Vaccine name *</label>
                        <input type="text" id="v_name" name="name" required placeholder="e.g. Measles (MMR)">
                    </div>
                    <div class="field span-2">
                        <label for="v_desc">Description</label>
                        <input type="text" id="v_desc" name="description" placeholder="Short purpose of the vaccine">
                    </div>
                    <div class="field">
                        <label for="v_min">Min age (months)</label>
                        <input type="number" id="v_min" name="min_age_months" value="0" min="0">
                    </div>
                    <div class="field">
                        <label for="v_max">Max age (months)</label>
                        <input type="number" id="v_max" name="max_age_months" value="120" min="0">
                    </div>
                    <div class="field">
                        <label for="v_doses">Doses required</label>
                        <input type="number" id="v_doses" name="doses_required" value="1" min="1">
                    </div>
                    <div class="field">
                        <label for="v_avail">Availability</label>
                        <select id="v_avail" name="available">
                            <option value="1">Available</option>
                            <option value="0">Unavailable</option>
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary btn-block" type="submit"><?= icon('plus') ?> Add vaccine</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ===== Edit vaccine modals ===== -->
<?php foreach ($vaccines as $v): ?>
    <div class="modal" id="modal-vaccine-<?= (int) $v['id'] ?>">
        <div class="modal-scrim" data-modal-close="modal-vaccine-<?= (int) $v['id'] ?>"></div>
        <div class="modal-card">
            <div class="modal-head">
                <h3>Edit vaccine</h3>
                <button class="modal-close" data-modal-close="modal-vaccine-<?= (int) $v['id'] ?>"><?= icon('x') ?></button>
            </div>
            <div class="modal-body">
                <form method="post" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form" value="vaccine">
                    <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                    <div class="form-grid">
                        <div class="field span-2">
                            <label for="ve_name_<?= (int) $v['id'] ?>">Vaccine name *</label>
                            <input type="text" id="ve_name_<?= (int) $v['id'] ?>" name="name" required
                                   value="<?= e($v['name']) ?>">
                        </div>
                        <div class="field span-2">
                            <label for="ve_desc_<?= (int) $v['id'] ?>">Description</label>
                            <input type="text" id="ve_desc_<?= (int) $v['id'] ?>" name="description"
                                   value="<?= e($v['description'] ?? '') ?>">
                        </div>
                        <div class="field">
                            <label for="ve_min_<?= (int) $v['id'] ?>">Min age (months)</label>
                            <input type="number" id="ve_min_<?= (int) $v['id'] ?>" name="min_age_months"
                                   value="<?= (int) $v['min_age_months'] ?>" min="0">
                        </div>
                        <div class="field">
                            <label for="ve_max_<?= (int) $v['id'] ?>">Max age (months)</label>
                            <input type="number" id="ve_max_<?= (int) $v['id'] ?>" name="max_age_months"
                                   value="<?= (int) $v['max_age_months'] ?>" min="0">
                        </div>
                        <div class="field">
                            <label for="ve_doses_<?= (int) $v['id'] ?>">Doses required</label>
                            <input type="number" id="ve_doses_<?= (int) $v['id'] ?>" name="doses_required"
                                   value="<?= (int) $v['doses_required'] ?>" min="1">
                        </div>
                        <div class="field">
                            <label for="ve_av_<?= (int) $v['id'] ?>">Availability</label>
                            <select id="ve_av_<?= (int) $v['id'] ?>" name="available">
                                <option value="1" <?= $v['available'] ? 'selected' : '' ?>>Available</option>
                                <option value="0" <?= $v['available'] ? '' : 'selected' ?>>Unavailable</option>
                            </select>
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
