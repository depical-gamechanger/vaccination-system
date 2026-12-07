<?php
/**
 * ============================================================
 *  Login (all three roles share one secure login form)
 * ============================================================
 */

require_once __DIR__ . '/../src/auth.php';

/* Already signed in? Go straight to the role dashboard. */
if (current_user()) {
    redirect(role_home(current_user()['role']));
}

$error = '';

if (is_post()) {
    $email    = strtolower(post('email'));
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        $user = attempt_login($email, $password);
        if ($user) {
            flash('success', 'Welcome back, ' . $user['name'] . '.');
            redirect(role_home($user['role']));
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}

public_header('Sign in');
?>

<section class="auth-shell">
    <div class="auth-card">
        <div class="brand" style="margin-bottom:20px">
            <?= svg_logo() ?>
            <span class="brand-text"><?= e(APP_NAME) ?><small><?= e(APP_TAGLINE) ?></small></span>
        </div>

        <h1>Sign in to your account</h1>
        <p class="auth-sub">Choose your role - one credential works across the whole platform.</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><span><?= e($error) ?></span></div>
        <?php endif; ?>
        <?= render_flashes() ?>

        <form method="post" action="">
            <?= csrf_field() ?>

            <div class="field" style="margin-bottom:14px">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" required placeholder="you@example.com"
                       value="<?= e($_POST['email'] ?? '') ?>" autocomplete="email">
            </div>

            <div class="field" style="margin-bottom:18px">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Enter your password"
                       autocomplete="current-password">
            </div>

            <button class="btn btn-primary btn-block" type="submit">
                Sign in <?= icon('arrow') ?>
            </button>
        </form>

        <div class="cred-list">
            <div class="cred"><code>admin@vms.local</code> / <code>Admin@123</code><span class="badge badge-neutral">Admin</span></div>
            <div class="cred"><code>parent@vms.local</code> / <code>Parent@123</code><span class="badge badge-neutral">Parent</span></div>
            <div class="cred"><code>hospital@vms.local</code> / <code>Hospital@123</code><span class="badge badge-neutral">Hospital</span></div>
        </div>

        <p class="auth-alt">
            New parent or hospital? <a href="<?= e(APP_URL) ?>/public/register.php">Create an account</a>
        </p>
    </div>
</section>

<?php public_footer(); ?>
