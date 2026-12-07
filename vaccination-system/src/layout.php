<?php
/**
 * ============================================================
 *  Shared layout: public pages + role dashboards + SVG icons
 * ============================================================
 *  Every page in the application renders through the helpers
 *  in this file so the look & feel stays 100% consistent.
 *  Icons are hand-built inline SVGs - no icon fonts, no emoji.
 * ============================================================
 */

require_once __DIR__ . '/auth.php';

/* -------------------------------------------------------------
 * SVG icon library (stroke based, inherits currentColor)
 * ------------------------------------------------------------- */
function icon(string $name, string $class = 'icon'): string
{
    $paths = [
        'logo'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3 5 6v5.2c0 4.4 2.9 7.6 7 9.8 4.1-2.2 7-5.4 7-9.8V6l-7-3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 8.5v5M9.5 11h5"/>',
        'grid'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4V4Zm10 0h6v6h-6V4ZM4 14h6v6H4v-6Zm10 0h6v6h-6v-6Z"/>',
        'child'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7 8.5c0-3.3-3.1-6-7-6s-7 2.7-7 6"/><path stroke-linecap="round" stroke-linejoin="round" d="M18 4.5c1.5.8 2.5 2 2.5 3.5M6 4.5C4.5 5.3 3.5 6.5 3.5 8"/>',
        'syringe'   => '<path stroke-linecap="round" stroke-linejoin="round" d="m18 3 3 3M16.5 5.5 5 17v2h2L18.5 7.5M13.5 8.5l2 2M11.5 10.5l2 2M9.5 12.5l2 2M4 20l2.5-2.5"/>',
        'calendar'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M7 3v3M17 3v3M4 9h16M6 5h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z"/>',
        'hospital'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 21V7a2 2 0 0 1 2-2h5v14M13 9h5a2 2 0 0 1 2 2v10M4 21h17M9 11h.01M9 15h.01M16 13h.01M16 17h.01M6.5 5V3"/>',
        'clipboard' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 4H7a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2M9 4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2M9 4v2h6V4M9 11h6M9 15h4"/>',
        'chart'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 20V10m6 10V4m6 16v-7m4 7H3"/>',
        'user'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7 9c0-3.9-3.1-7-7-7s-7 3.1-7 7"/>',
        'logout'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 12H3m0 0 4-4m-4 4 4 4M13 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5"/>',
        'menu'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>',
        'check'     => '<path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/>',
        'x'         => '<path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6 6 18"/>',
        'clock'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>',
        'search'    => '<path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.3-4.3M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14Z"/>',
        'plus'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>',
        'edit'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5Z"/>',
        'trash'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2m3 0-.8 13a1 1 0 0 1-1 1H8.8a1 1 0 0 1-1-1L7 7m3 4v6m4-6v6"/>',
        'shield'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3 5 6v5.2c0 4.4 2.9 7.6 7 9.8 4.1-2.2 7-5.4 7-9.8V6l-7-3Z"/>',
        'bell'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M6 9a6 6 0 1 1 12 0c0 5 2 6 2 6H4s2-1 2-6Zm4 9a2 2 0 0 0 4 0"/>',
        'pin'       => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.1-7-11a7 7 0 1 1 14 0c0 4.9-7 11-7 11Zm0-9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/>',
        'phone'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M5 4h4l2 5-2.5 1.5a12 12 0 0 0 5 5L15 13l5 2v4a1 1 0 0 1-1 1A16 16 0 0 1 4 5a1 1 0 0 1 1-1Z"/>',
        'mail'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1Zm0 1 8 6 8-6"/>',
        'arrow'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m0 0-5-5m5 5-5 5"/>',
        'info'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>',
        'pill'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 20.5 20.5 10.5a4.9 4.9 0 0 0-7-7L3.5 13.5a4.9 4.9 0 0 0 7 7Zm0-14 7 7"/>',
        'sun'       => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 4V2m0 20v-2m8-8h2M2 12h2m13.66-5.66 1.41-1.41M4.93 19.07l1.41-1.41m0-11.32L4.93 4.93m14.14 14.14-1.41-1.41M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/>',
        'moon'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M20.5 14.5A8.5 8.5 0 1 1 9.5 3.5a7 7 0 0 0 11 11Z"/>',
        'sparkle'   => '<path stroke-linecap="round" stroke-linejoin="round" d="m12 3 1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3Zm7 11 .9 2.1L22 17l-2.1.9L19 20l-.9-2.1L16 17l2.1-.9L19 14Z"/>',
    ];

    $body = $paths[$name] ?? $paths['info'];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        . 'stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . $body . '</svg>';
}

/** Brand logo (shield + medical cross). */
function svg_logo(string $class = 'brand-icon'): string
{
    return icon('logo', $class);
}

/* -------------------------------------------------------------
 * Public pages (landing / login / register / installer)
 * ------------------------------------------------------------- */
function public_header(string $title): void
{
    $page = basename($_SERVER['SCRIPT_NAME'] ?? '');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> &middot; <?= e(APP_NAME) ?></title>
    <script>(function(){try{var t=localStorage.getItem('vms-theme');if(!t&&window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches){t='dark'}document.documentElement.setAttribute('data-theme',t||'light')}catch(e){document.documentElement.setAttribute('data-theme','light')}})();</script>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<header class="nav">
    <div class="container nav-inner">
        <a class="brand" href="<?= e(APP_URL) ?>/public/index.php">
            <?= svg_logo() ?>
            <span class="brand-text"><?= e(APP_NAME) ?><small><?= e(APP_TAGLINE) ?></small></span>
        </a>
        <nav class="nav-links" id="navLinks">
            <a href="<?= e(APP_URL) ?>/public/index.php" class="<?= $page === 'index.php' ? 'active' : '' ?>">Home</a>
            <a href="<?= e(APP_URL) ?>/public/index.php#modules">Modules</a>
            <a href="<?= e(APP_URL) ?>/public/index.php#hospitals">Hospitals</a>
            <a href="<?= e(APP_URL) ?>/public/register.php" class="nav-cta">Get started</a>
        </nav>
        <div class="nav-actions">
            <button class="theme-toggle" data-theme-toggle type="button" aria-label="Toggle dark mode" title="Light / dark theme">
                <?= icon('moon', 'icon icon-moon') ?>
                <?= icon('sun', 'icon icon-sun') ?>
            </button>
            <a class="btn btn-ghost nav-signin" href="<?= e(APP_URL) ?>/public/login.php">Sign in</a>
        </div>
        <button class="nav-burger" id="navBurger" aria-label="Toggle navigation">
            <?= icon('menu') ?>
        </button>
    </div>
</header>
<main>
    <?php
}

function public_footer(): void
{
    ?>
</main>

<footer class="footer">
    <div class="container footer-grid">
        <div>
            <div class="brand footer-brand">
                <?= svg_logo() ?>
                <span class="brand-text"><?= e(APP_NAME) ?><small><?= e(APP_TAGLINE) ?></small></span>
            </div>
            <p class="muted">A complete e-Vaccination platform connecting parents, hospitals and administrators
                on one secure system.</p>
        </div>
        <div>
            <h4>Quick links</h4>
            <a href="<?= e(APP_URL) ?>/public/login.php">Sign in</a>
            <a href="<?= e(APP_URL) ?>/public/register.php">Parent registration</a>
            <a href="<?= e(APP_URL) ?>/public/register.php">Hospital registration</a>
        </div>
        <div>
            <h4>Modules</h4>
            <a href="<?= e(APP_URL) ?>/public/index.php#modules">Administrator</a>
            <a href="<?= e(APP_URL) ?>/public/index.php#modules">Parent</a>
            <a href="<?= e(APP_URL) ?>/public/index.php#modules">Hospital</a>
        </div>
        <div>
            <h4>Contact</h4>
            <p class="muted">support@vaxicare.pk</p>
            <p class="muted">+92 21 3456 7890</p>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</span>
        <span>PHP &middot; MySQL &middot; Apache compatible project</span>
    </div>
</footer>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
    <?php
}

/* -------------------------------------------------------------
 * Dashboard pages (admin / parent / hospital)
 * ------------------------------------------------------------- */

/**
 * Sidebar navigation definition for the active role.
 *
 * @return array<string, array{0:string,1:string}> label => [route, icon]
 */
function nav_for_role(string $role): array
{
    return match ($role) {
        'admin' => [
            'Dashboard' => ['/public/admin/index.php', 'grid'],
            'Children'  => ['/public/admin/children.php', 'child'],
            'Requests'  => ['/public/admin/requests.php', 'clipboard'],
            'Bookings'  => ['/public/admin/bookings.php', 'calendar'],
            'Vaccines'  => ['/public/admin/vaccines.php', 'syringe'],
            'Hospitals' => ['/public/admin/hospitals.php', 'hospital'],
            'Reports'   => ['/public/admin/reports.php', 'chart'],
        ],
        'parent' => [
            'Dashboard'          => ['/public/parent/index.php', 'grid'],
            'My Children'        => ['/public/parent/children.php', 'child'],
            'Vaccination Dates'  => ['/public/parent/schedule.php', 'calendar'],
            'Book Hospital'      => ['/public/parent/book.php', 'hospital'],
            'Vaccination Report' => ['/public/parent/reports.php', 'chart'],
            'My Profile'         => ['/public/parent/profile.php', 'user'],
        ],
        'hospital' => [
            'Dashboard'    => ['/public/hospital/index.php', 'grid'],
            'Appointments' => ['/public/hospital/appointments.php', 'clipboard'],
            'My Profile'   => ['/public/hospital/profile.php', 'user'],
        ],
        default => [],
    };
}

/**
 * Open the dashboard shell: head + sidebar + topbar.
 *
 * @param string $title   page heading shown in the topbar
 * @param string $active  nav key to highlight (e.g. "Vaccines")
 */
function dashboard_header(string $title, string $active): void
{
    $user = current_user();
    if (!$user) {
        redirect('/public/login.php');
    }
    $role  = $user['role'];
    $nav   = nav_for_role($role);
    $roleLabel = ucfirst($role);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> &middot; <?= e(APP_NAME) ?> Panel</title>
    <script>(function(){try{var t=localStorage.getItem('vms-theme');if(!t&&window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches){t='dark'}document.documentElement.setAttribute('data-theme',t||'light')}catch(e){document.documentElement.setAttribute('data-theme','light')}})();</script>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="app-body">
<div class="app-shell" id="appShell">

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <a class="brand" href="<?= e(APP_URL) ?>/public/index.php">
                <?= svg_logo() ?>
                <span class="brand-text"><?= e(APP_NAME) ?><small><?= e($roleLabel) ?> panel</small></span>
            </a>
        </div>

        <nav class="side-nav">
            <?php foreach ($nav as $label => [$route, $ico]): ?>
                <a href="<?= e(APP_URL . $route) ?>" class="<?= $label === $active ? 'active' : '' ?>">
                    <?= icon($ico) ?><span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-foot">
            <div class="side-user">
                <span class="avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
                <span class="side-user-meta">
                    <strong><?= e($user['name']) ?></strong>
                    <small><?= e($roleLabel) ?></small>
                </span>
            </div>
            <a class="side-logout" href="<?= e(APP_URL) ?>/public/logout.php">
                <?= icon('logout') ?><span>Logout</span>
            </a>
        </div>
    </aside>

    <div class="app-main">
        <header class="topbar">
            <button class="icon-btn" id="sideBurger" aria-label="Toggle sidebar">
                <?= icon('menu') ?>
            </button>
            <h1 class="topbar-title"><?= e($title) ?></h1>
            <div class="topbar-right">
                <span class="topbar-role"><?= e($roleLabel) ?></span>
                <button class="theme-toggle" data-theme-toggle type="button" aria-label="Toggle dark mode" title="Light / dark theme">
                    <?= icon('moon', 'icon icon-moon') ?>
                    <?= icon('sun', 'icon icon-sun') ?>
                </button>
                <a class="avatar avatar-btn" href="<?= e(APP_URL) . role_home($role) ?>"
                   title="Home"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></a>
            </div>
        </header>

        <main class="content">
            <?= render_flashes() ?>
    <?php
}

/** Close the dashboard shell. */
function dashboard_footer(): void
        {
        ?>
        </main>
        <div class="sidebar-scrim" id="sidebarScrim"></div>
    </div>
</div>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
    <?php
}

/**
 * Page section wrapper with heading + optional action button.
 *
 * @param string $heading
 * @param string $sub
 * @param string $actionHtml optional right-aligned action
 */
function section_card(string $heading, string $sub, string $actionHtml = ''): void
{
    ?>
    <div class="section-head">
        <div>
            <h2><?= e($heading) ?></h2>
            <p class="muted"><?= e($sub) ?></p>
        </div>
        <?php if ($actionHtml !== ''): ?>
            <div class="section-actions"><?= $actionHtml ?></div>
        <?php endif; ?>
    </div>
    <?php
}

/** Render a status badge for a lifecycle value. */
function badge(string $status): string
{
    $label = ucfirst(str_replace('_', ' ', $status));
    return '<span class="badge ' . status_badge($status) . '">' . e($label) . '</span>';
}
