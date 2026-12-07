<?php
/**
 * ============================================================
 *  Registration - parent account or hospital account
 * ============================================================
 *  The tab state travels through a hidden input so server-side
 *  validation always re-renders the correct panel.
 * ============================================================
 */

require_once __DIR__ . '/../src/auth.php';

if (current_user()) {
    redirect(role_home(current_user()['role']));
}

$tab   = in_array($_POST['tab'] ?? $_GET['tab'] ?? 'parent', ['parent', 'hospital'], true)
       ? ($_POST['tab'] ?? $_GET['tab'] ?? 'parent')
       : 'parent';
$errors = [];

/* ---------- Parent registration ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tab === 'parent') {
    $name    = post('name');
    $email   = strtolower(post('email'));
    $phone   = post('phone');
    $address = post('address');
    $pass    = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if (csrf_check($_POST['csrf'] ?? '') === false) {
        $errors[] = 'Security token expired. Please try again.';
    }
    if ($name === '' || $email === '' || $phone === '' || $pass === '') {
        $errors[] = 'All required fields must be filled in.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($pass) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($pass !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if (!$errors && fetch_one('SELECT id FROM users WHERE email = ?', [$email])) {
        $errors[] = 'An account with this email already exists.';
    }

    if (!$errors) {
        register_parent([
            'name' => $name, 'email' => $email, 'password' => $pass,
            'phone' => $phone, 'address' => $address,
        ]);
        attempt_login($email, $pass);
        flash('success', 'Account created successfully. Welcome to ' . APP_NAME . '.');
        redirect('/public/parent/index.php');
    }
    $tab = 'parent';
}

/* ---------- Hospital registration ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tab === 'hospital') {
    $name     = post('name');
    $email    = strtolower(post('email'));
    $phone    = post('phone');
    $address  = post('address');
    $location = post('location');
    $hospital = post('hospital');
    $pass     = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (csrf_check($_POST['csrf'] ?? '') === false) {
        $errors[] = 'Security token expired. Please try again.';
    }
    if ($name === '' || $email === '' || $phone === '' || $address === '' || $location === '' || $hospital === '' || $pass === '') {
        $errors[] = 'All required fields must be filled in.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($pass) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($pass !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if (!$errors && fetch_one('SELECT id FROM users WHERE email = ?', [$email])) {
        $errors[] = 'An account with this email already exists.';
    }

    if (!$errors) {
        register_hospital([
            'name' => $name, 'email' => $email, 'password' => $pass,
            'phone' => $phone, 'address' => $address, 'location' => $location,
            'hospital' => $hospital,
        ]);
        attempt_login($email, $pass);
        flash('success', 'Hospital registered. Your profile is now visible to parents.');
        redirect('/public/hospital/index.php');
    }
    $tab = 'hospital';
}

public_header('Create account');
?>

<section class="auth-shell">
    <div class="auth-card wide">
        <div class="brand" style="margin-bottom:18px">
            <?= svg_logo() ?>
            <span class="brand-text"><?= e(APP_NAME) ?><small><?= e(APP_TAGLINE) ?></small></span>
        </div>

        <h1>Create your account</h1>
        <p class="auth-sub">Parents and hospitals register here. Administrators are created by the system.</p>

        <?php if ($errors): ?>
            <div class="alert alert-error"><span><?= e(implode(' ', $errors)) ?></span></div>
        <?php endif; ?>

        <div class="tabs" role="tablist">
            <button type="button" data-tab="parent" data-tab-group="reg"
                    class="<?= $tab === 'parent' ? 'active' : '' ?>">
                <?= icon('user') ?> Parent
            </button>
            <button type="button" data-tab="hospital" data-tab-group="reg"
                    class="<?= $tab === 'hospital' ? 'active' : '' ?>">
                <?= icon('hospital') ?> Hospital
            </button>
        </div>

        <!-- ================= PARENT PANEL ================= -->
        <div class="tab-panel <?= $tab === 'parent' ? 'active' : '' ?>" data-panel="parent" data-panel-group="reg">
            <form method="post" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="tab" id="tab_input_reg" value="parent">

                <div class="form-grid">
                    <div class="field span-2">
                        <label for="p_name">Full name *</label>
                        <input type="text" id="p_name" name="name" required placeholder="e.g. Sara Ahmed"
                               value="<?= e($_POST['name'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="p_email">Email *</label>
                        <input type="email" id="p_email" name="email" required placeholder="you@example.com"
                               value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="p_phone">Phone *</label>
                        <input type="text" id="p_phone" name="phone" required placeholder="03XX-XXXXXXX"
                               value="<?= e($_POST['phone'] ?? '') ?>">
                    </div>
                    <div class="field span-2">
                        <label for="p_address">Address</label>
                        <input type="text" id="p_address" name="address" placeholder="House, street, city"
                               value="<?= e($_POST['address'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="p_pass">Password *</label>
                        <input type="password" id="p_pass" name="password" required minlength="6"
                               placeholder="Minimum 6 characters">
                    </div>
                    <div class="field">
                        <label for="p_confirm">Confirm password *</label>
                        <input type="password" id="p_confirm" name="confirm" required minlength="6"
                               placeholder="Repeat password">
                    </div>
                </div>

                <div class="form-actions">
                    <button class="btn btn-primary btn-block" type="submit">
                        Create parent account <?= icon('arrow') ?>
                    </button>
                </div>
            </form>
        </div>

        <!-- ================= HOSPITAL PANEL ================= -->
        <div class="tab-panel <?= $tab === 'hospital' ? 'active' : '' ?>" data-panel="hospital" data-panel-group="reg">
            <form method="post" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="tab" value="hospital">

                <div class="form-grid">
                    <div class="field span-2">
                        <label for="h_hospital">Hospital name *</label>
                        <input type="text" id="h_hospital" name="hospital" required placeholder="e.g. City Care Hospital"
                               value="<?= e($_POST['hospital'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="h_name">Contact person *</label>
                        <input type="text" id="h_name" name="name" required placeholder="Full name"
                               value="<?= e($_POST['name'] ?? ($hospital ?? '')) ?>">
                    </div>
                    <div class="field">
                        <label for="h_email">Email *</label>
                        <input type="email" id="h_email" name="email" required placeholder="info@hospital.pk"
                               value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="h_phone">Phone *</label>
                        <input type="text" id="h_phone" name="phone" required placeholder="021-XXXXXXX"
                               value="<?= e($_POST['phone'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="h_location">City / location *</label>
                        <input type="text" id="h_location" name="location" required placeholder="e.g. Karachi"
                               value="<?= e($_POST['location'] ?? '') ?>">
                    </div>
                    <div class="field span-2">
                        <label for="h_address">Full address *</label>
                        <input type="text" id="h_address" name="address" required placeholder="Street, area, city"
                               value="<?= e($_POST['address'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="h_pass">Password *</label>
                        <input type="password" id="h_pass" name="password" required minlength="6"
                               placeholder="Minimum 6 characters">
                    </div>
                    <div class="field">
                        <label for="h_confirm">Confirm password *</label>
                        <input type="password" id="h_confirm" name="confirm" required minlength="6"
                               placeholder="Repeat password">
                    </div>
                </div>

                <div class="form-actions">
                    <button class="btn btn-primary btn-block" type="submit">
                        Register hospital <?= icon('arrow') ?>
                    </button>
                </div>
            </form>
        </div>

        <p class="auth-alt">
            Already registered? <a href="<?= e(APP_URL) ?>/public/login.php">Sign in instead</a>
        </p>
    </div>
</section>

<?php public_footer(); ?>
