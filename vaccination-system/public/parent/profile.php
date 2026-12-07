<?php
/**
 * ============================================================
 *  Parent - my profile (account details + password change)
 * ============================================================
 */

require_once __DIR__ . '/../../src/auth.php';
require_role('parent');

$parentId = (int) current_user()['id'];

/* ---------- Update profile details ---------- */
if (is_post() && post('form') === 'profile') {
    $name    = post('name');
    $phone   = post('phone');
    $address = post('address');

    if ($name === '') {
        flash('error', 'Name cannot be empty.');
    } else {
        execute(
            'UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?',
            [$name, $phone, $address, $parentId]
        );
        flash('success', 'Profile updated successfully.');
    }
    redirect('/public/parent/profile.php');
}

/* ---------- Change password ---------- */
if (is_post() && post('form') === 'password') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $user = fetch_one('SELECT password FROM users WHERE id = ?', [$parentId]);

    if (!$user || !password_verify($current, $user['password'])) {
        flash('error', 'Current password is incorrect.');
    } elseif (strlen($new) < 6) {
        flash('error', 'New password must be at least 6 characters long.');
    } elseif ($new !== $confirm) {
        flash('error', 'New passwords do not match.');
    } else {
        execute('UPDATE users SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $parentId]);
        flash('success', 'Password changed successfully.');
    }
    redirect('/public/parent/profile.php');
}

$user = current_user();

/* Quick account stats. */
$childCount = (int) scalar('SELECT COUNT(*) FROM children WHERE parent_id = ?', [$parentId]);
$requestCount = (int) scalar('SELECT COUNT(*) FROM appointment_requests WHERE parent_id = ?', [$parentId]);

dashboard_header('My profile', 'My Profile');
?>

<div class="split-equal">
    <!-- Profile details -->
    <div class="panel">
        <div class="panel-head">
            <div>
                <h3>Account details</h3>
                <span class="muted">Registered as parent on <?= e(fmt_date($user['created_at'])) ?></span>
            </div>
            <span class="avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
        </div>
        <div class="panel-body">
            <dl class="dl" style="margin-bottom:18px">
                <div class="dl-row"><dt>Full name</dt><dd><?= e($user['name']) ?></dd></div>
                <div class="dl-row"><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
                <div class="dl-row"><dt>Role</dt><dd><span class="badge badge-success">Parent</span></dd></div>
                <div class="dl-row"><dt>Children</dt><dd><?= $childCount ?></dd></div>
                <div class="dl-row"><dt>Requests raised</dt><dd><?= $requestCount ?></dd></div>
            </dl>

            <form method="post" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="profile">
                <div class="form-grid">
                    <div class="field span-2">
                        <label for="pr_name">Full name</label>
                        <input type="text" id="pr_name" name="name" required value="<?= e($user['name']) ?>">
                    </div>
                    <div class="field span-2">
                        <label for="pr_email">Email (locked)</label>
                        <input type="email" id="pr_email" value="<?= e($user['email']) ?>" disabled>
                        <small>Contact an administrator to change the login email.</small>
                    </div>
                    <div class="field">
                        <label for="pr_phone">Phone</label>
                        <input type="text" id="pr_phone" name="phone" value="<?= e($user['phone'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="pr_address">Address</label>
                        <input type="text" id="pr_address" name="address" value="<?= e($user['address'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary btn-block" type="submit"><?= icon('check') ?> Save profile</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Password -->
    <div class="panel">
        <div class="panel-head">
            <div>
                <h3>Change password</h3>
                <span class="muted">Keep your account credentials safe</span>
            </div>
        </div>
        <div class="panel-body">
            <form method="post" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="password">
                <div class="field" style="margin-bottom:14px">
                    <label for="pw_current">Current password</label>
                    <input type="password" id="pw_current" name="current_password" required autocomplete="current-password">
                </div>
                <div class="field" style="margin-bottom:14px">
                    <label for="pw_new">New password</label>
                    <input type="password" id="pw_new" name="new_password" required minlength="6"
                           autocomplete="new-password">
                    <small>Minimum 6 characters.</small>
                </div>
                <div class="field" style="margin-bottom:18px">
                    <label for="pw_confirm">Confirm new password</label>
                    <input type="password" id="pw_confirm" name="confirm_password" required minlength="6"
                           autocomplete="new-password">
                </div>
                <button class="btn btn-dark btn-block" type="submit"><?= icon('shield') ?> Update password</button>
            </form>
        </div>
    </div>
</div>

<?php dashboard_footer(); ?>
