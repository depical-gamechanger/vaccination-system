<?php
/**
 * ============================================================
 *  Landing page (public website home)
 * ============================================================
 *  Shows the project overview, the three system modules,
 *  how the workflow runs and the registered hospitals.
 * ============================================================
 */

require_once __DIR__ . '/../src/auth.php';

/* Stats are optional - the site still renders if the installer has not run. */
$stats = ['children' => 0, 'vaccines' => 0, 'hospitals' => 0, 'doses' => 0];
$hospitals = [];
try {
    $stats['children']  = (int) scalar('SELECT COUNT(*) FROM children');
    $stats['vaccines']  = (int) scalar('SELECT COUNT(*) FROM vaccines');
    $stats['hospitals'] = (int) scalar('SELECT COUNT(*) FROM hospitals');
    $stats['doses']     = (int) scalar("SELECT COUNT(*) FROM vaccination_records WHERE status = 'vaccinated'");
    $hospitals = fetch_all('SELECT name, address, location, phone FROM hospitals ORDER BY id LIMIT 6');
} catch (Throwable $e) {
    /* database not installed yet - landing page continues with zero stats */
}

$modules = [
    [
        'tag' => 'Role 01', 'icon' => 'shield', 'title' => 'Administrator',
        'text' => 'Full control over the platform: children profiles, vaccine stock, hospital directory, appointment approvals and date-wise vaccination reports.',
        'points' => ['Approve or reject parent requests', 'Add, update & delete hospitals', 'Available / unavailable vaccine list', 'Date-wise vaccination reporting'],
    ],
    [
        'tag' => 'Role 02', 'icon' => 'user', 'title' => 'Parent',
        'text' => 'A complete self-service portal for families - register children, receive upcoming vaccination reminders, book a hospital and download reports.',
        'points' => ['Register & login securely', 'Maintain child details', 'Book hospital online', 'Report of vaccination taken'],
    ],
    [
        'tag' => 'Role 03', 'icon' => 'hospital', 'title' => 'Hospital',
        'text' => 'Hospitals manage their own profile and receive approved appointments, then update each dose as vaccinated or not.',
        'points' => ['Register & login with address', 'Receive approved appointments', 'Update vaccination status', 'Track daily caseload'],
    ],
];

$steps = [
    ['icon' => 'user', 'title' => 'Parent registers', 'text' => 'A parent creates an account and adds the profile of each child.'],
    ['icon' => 'syringe', 'title' => 'Vaccine selected', 'text' => 'The system schedules age-appropriate doses from the vaccine catalogue.'],
    ['icon' => 'calendar', 'title' => 'Hospital booked', 'text' => 'The parent picks a hospital and preferred date - a request is raised.'],
    ['icon' => 'check', 'title' => 'Admin approves', 'text' => 'The administrator verifies the request and forwards it to the hospital.'],
    ['icon' => 'hospital', 'title' => 'Dose administered', 'text' => 'The hospital marks the appointment as vaccinated and the report is updated.'],
];

public_header('Home');
?>

<!-- ============ HERO ============ -->
<section class="hero">
    <div class="container hero-inner">
        <div>
            <span class="eyebrow"><?= icon('shield', 'icon icon-sm') ?> E-Vaccination Platform</span>
            <h1>Every child deserves a <em>complete</em> vaccination record.</h1>
            <p class="lead">
                <?= e(APP_NAME) ?> replaces manual, school-based registers with a single online system -
                parents book hospitals, administrators approve requests and hospitals confirm every dose in real time.
            </p>
            <div class="hero-cta">
                <a class="btn btn-primary" href="<?= e(APP_URL) ?>/public/register.php">
                    Create parent account <?= icon('arrow') ?>
                </a>
                <a class="btn btn-ghost" href="<?= e(APP_URL) ?>/public/login.php">
                    Sign in to dashboard
                </a>
            </div>
            <div class="hero-points">
                <span class="hero-point"><?= icon('check') ?> Admin approval workflow</span>
                <span class="hero-point"><?= icon('check') ?> Hospital status tracking</span>
                <span class="hero-point"><?= icon('check') ?> Date-wise reports</span>
            </div>
        </div>

        <div class="hero-visual" aria-hidden="true">
            <div class="hv-row">
                <span class="hv-ico teal"><?= icon('child') ?></span>
                <span><strong>Child profile synced</strong><small>Ali Ahmed - age 2y 8m</small></span>
                <span class="badge badge-success">Active</span>
            </div>
            <div class="hv-row">
                <span class="hv-ico navy"><?= icon('calendar') ?></span>
                <span><strong>Measles dose 1 due</strong><small>City Care Hospital - upcoming</small></span>
                <span class="badge badge-warning">Scheduled</span>
            </div>
            <div class="hv-row">
                <span class="hv-ico sky"><?= icon('clipboard') ?></span>
                <span><strong>Appointment request</strong><small>Waiting for admin approval</small></span>
                <span class="badge badge-warning">Pending</span>
            </div>
            <div class="hv-row">
                <span class="hv-ico amber"><?= icon('syringe') ?></span>
                <span><strong>OPV dose 1 recorded</strong><small>Administered &amp; verified</small></span>
                <span class="badge badge-success">Vaccinated</span>
            </div>
        </div>
    </div>

    <div class="container stats-strip">
        <div class="stat-box"><div class="stat-num"><?= (int) $stats['children'] ?></div><div class="stat-label">Children registered</div></div>
        <div class="stat-box"><div class="stat-num"><?= (int) $stats['doses'] ?></div><div class="stat-label">Doses administered</div></div>
        <div class="stat-box"><div class="stat-num"><?= (int) $stats['hospitals'] ?></div><div class="stat-label">Partner hospitals</div></div>
        <div class="stat-box"><div class="stat-num"><?= (int) $stats['vaccines'] ?></div><div class="stat-label">Vaccines in catalogue</div></div>
    </div>
    <div style="height:46px"></div>
</section>

<!-- ============ MODULES ============ -->
<section class="section alt" id="modules">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>System modules</h2>
                <p class="muted">Three role-based modules cover the complete vaccination lifecycle - from registration to the final report.</p>
            </div>
        </div>

        <div class="grid-3">
            <?php foreach ($modules as $m): ?>
                <article class="feature-card">
                    <span class="fc-tag"><?= e($m['tag']) ?></span>
                    <span class="fc-icon"><?= icon($m['icon']) ?></span>
                    <h3><?= e($m['title']) ?></h3>
                    <p><?= e($m['text']) ?></p>
                    <ul class="fc-list">
                        <?php foreach ($m['points'] as $point): ?>
                            <li><?= icon('check') ?><span><?= e($point) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============ HOW IT WORKS ============ -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>How the workflow runs</h2>
                <p class="muted">A single request travels through every stakeholder with a complete audit trail.</p>
            </div>
        </div>
        <div class="steps">
            <?php foreach ($steps as $i => $s): ?>
                <div class="step">
                    <?= icon($s['icon']) ?>
                    <h4><?= e($s['title']) ?></h4>
                    <p><?= e($s['text']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============ HOSPITALS ============ -->
<section class="section alt" id="hospitals">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Registered hospitals</h2>
                <p class="muted">Hospitals join the network themselves and start receiving approved appointments.</p>
            </div>
            <a class="btn btn-ghost" href="<?= e(APP_URL) ?>/public/register.php">Register your hospital <?= icon('arrow') ?></a>
        </div>

        <?php if (!$hospitals): ?>
            <div class="panel"><div class="empty">
                <?= icon('hospital') ?>
                <strong>No hospitals registered yet</strong>
                <span>Run the installer and register the first hospital to populate this section.</span>
            </div></div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($hospitals as $h): ?>
                    <article class="hospital-card">
                        <span class="hv-ico"><?= icon('hospital') ?></span>
                        <div>
                            <h3><?= e($h['name']) ?></h3>
                            <span class="badge badge-success">Verified</span>
                            <div class="hospital-meta">
                                <span><?= icon('pin') ?> <?= e($h['address']) ?></span>
                                <span><?= icon('phone') ?> <?= e($h['phone']) ?></span>
                                <span><?= icon('pin') ?> <?= e($h['location']) ?></span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ============ CTA ============ -->
<section class="section">
    <div class="container">
        <div class="cta-band">
            <div>
                <h2>Ready to protect every child on schedule?</h2>
                <p>Join the e-Vaccination system as a parent or hospital - administrators get complete control over every module.</p>
            </div>
            <div class="btn-row" style="position:relative">
                <a class="btn btn-primary" href="<?= e(APP_URL) ?>/public/register.php">Register now</a>
                <a class="btn btn-ghost" href="<?= e(APP_URL) ?>/public/login.php">Sign in</a>
            </div>
        </div>
    </div>
</section>

<?php public_footer(); ?>
