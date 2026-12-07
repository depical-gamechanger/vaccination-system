<?php
/**
 * ============================================================
 *  Hospital - my profile (hospital details + account)
 * ============================================================
 */

require_once __DIR__ . '/../../src/auth.php';
require_role('hospital');

$hospital = current_hospital();
if (!$hospital) {
    flash('error', 'Hospital profile not found.');
    redirect('/public/logout.php');
}

$userId  = (int) current_user()['id'];
$hid     = (int) $hospital['id'];

/* ---------- Update hospital details ---------- */
if (is_post() && post('form') === 'hospital') {
    $name     = post('name');
    $address  = post('address');
    $location = post('location');
    $phone    = post('phone');

    if ($name === '' || $address === '' || $location === '' || $phone === '') {
        flash('error', 'Name, address, location and phone are required.');
    } else {
        execute(
            'UPDATE hospitals SET name = ?, address = ?, location = ?, phone = ? WHERE id = ? AND user_id = ?',
            [$name, $address, $location, $phone, $hid, $userId]
        );
        execute('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?', [$name, $phone, $address, $userId]);
        flash('success', 'Hospital profile updated.');
    }
    redirect('/public/hospital/profile.php');
}

/* ---------- Change account password ---------- */
if (is_post() && post('form') === 'password') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $user = fetch_one('SELECT password FROM users WHERE id = ?', [$userId]);

    if (!$user || !password_verify($current, $user['password'])) {
        flash('error', 'Current password is incorrect.');
    } elseif (strlen($new) < 6) {
        flash('error', 'New password must be at least 6 characters long.');
    } elseif ($new !== $confirm) {
        flash('error', 'New passwords do not match.');
    } else {
        execute('UPDATE users SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $userId]);
        flash('success', 'Password changed successfully.');
    }
    redirect('/public/hospital/profile.php');
}

$user  = current_user();
$bookingsTotal = (int) scalar('SELECT COUNT(*) FROM appointment_requests WHERE hospital_id = ?', [$hid]);
$dosesTotal    = (int) scalar("SELECT COUNT(*) FROM vaccination_records WHERE hospital_id = ? AND status = 'vaccinated'", [$hid]);

dashboard_header('My profile', 'My Profile');
?>

<div class="split-equal">
    <div class="panel">
        <div class="panel-head">
            <div>
                <h3>Hospital details</h3>
                <span class="muted">Visible to every parent while booking</span>
            </div>
            <span class="badge badge-success">Verified</span>
        </div>
        <div class="panel-body">
            <dl class="dl" style="margin-bottom:18px">
                <div class="dl-row"><dt>Registered on</dt><dd><?= e(fmt_date($user['created_at'])) ?></dd></div>
                <div class="dl-row"><dt>Login email</dt><dd><?= e($user['email']) ?></dd></div>
                <div class="dl-row"><dt>Total bookings</dt><dd><?= $bookingsTotal ?></dd></div>
                <div class="dl-row"><dt>Doses vaccinated</dt><dd><?= $dosesTotal ?></dd></div>
            </dl>

            <form method="post" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="hospital">
                <div class="form-grid">
                    <div class="field span-2">
                        <label for="hp_name">Hospital name *</label>
                        <input type="text" id="hp_name" name="name" required value="<?= e($hospital['name']) ?>">
                    </div>
                    <div class="field span-2">
                        <label for="hp_address">Full address *</label>
                        <input type="text" id="hp_address" name="address" required value="<?= e($hospital['address']) ?>">
                    </div>
                    <div class="field">
                        <label for="hp_location">City / location *</label>
                        <input type="text" id="hp_location" name="location" required value="<?= e($hospital['location']) ?>">
                    </div>
                    <div class="field">
                        <label for="hp_phone">Phone *</label>
                        <input type="text" id="hp_phone" name="phone" required value="<?= e($hospital['phone']) ?>">
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary btn-block" type="submit"><?= icon('check') ?> Save hospital details</button>
                </div>
            </form>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h3>Account password</h3>
                <span class="muted">Credentials for this hospital login</span>
            </div>
        </div>
        <div class="panel-body">
            <form method="post" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="password">
                <div class="field" style="margin-bottom:14px">
                    <label for="hpw_current">Current password</label>
                    <input type="password" id="hpw_current" name="current_password" required autocomplete="current-password">
                </div>
                <div class="field" style="margin-bottom:14px">
                    <label for="hpw_new">New password</label>
                    <input type="password" id="hpw_new" name="new_password" required minlength="6" autocomplete="new-password">
                    <small>Minimum 6 characters.</small>
                </div>
                <div class="field" style="margin-bottom:18px">
                    <label for="hpw_confirm">Confirm new password</label>
                    <input type="password" id="hpw_confirm" name="confirm_password" required minlength="6" autocomplete="new-password">
                </div>
                <button class="btn btn-dark btn-block" type="submit"><?= icon('shield') ?> Update password</button>
            </form>
        </div>
    </div>
</div>

<?php dashboard_footer(); ?>
