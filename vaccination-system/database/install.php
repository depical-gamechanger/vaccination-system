<?php
/**
 * ============================================================
 *  One-time installer: creates tables + demo data
 * ============================================================
 *  Open /database/install.php in the browser after importing
 *  the project, or run:  php database/install.php
 *  The script is idempotent - running it twice will not
 *  duplicate demo rows.
 * ============================================================
 */

require_once __DIR__ . '/../src/auth.php';

$installed = false;
$summary   = [];

/* -------------------------------------------------------------
 * 1. Create every table from schema.sql (idempotent DDL)
 * ------------------------------------------------------------- */
try {
    $schema = file_get_contents(__DIR__ . '/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('schema.sql not found.');
    }

    // Strip comments and split on ';' so we can execute statement by statement.
    $clean  = preg_replace('/^--.*$/m', '', $schema);
    $parts  = array_filter(array_map('trim', explode(';', $clean)));

    foreach ($parts as $statement) {
        db()->exec($statement);
    }
    $summary[] = 'Database tables created / verified.';
    $installed = true;
} catch (Throwable $e) {
    $error = $e->getMessage();
}

/* -------------------------------------------------------------
 * 2. Seed demo data only when users table is empty
 * ------------------------------------------------------------- */
if ($installed && (int) scalar('SELECT COUNT(*) FROM users') === 0) {

    /* --- Admin account --- */
    execute(
        'INSERT INTO users (role, name, email, password, phone, address) VALUES (?,?,?,?,?,?)',
        ['admin', 'System Administrator', 'admin@vms.local',
         password_hash('Admin@123', PASSWORD_DEFAULT), '0300-0000000', 'VaxiCare HQ, Karachi']
    );

    /* --- Parent account with two children --- */
    execute(
        'INSERT INTO users (role, name, email, password, phone, address) VALUES (?,?,?,?,?,?)',
        ['parent', 'Sara Ahmed', 'parent@vms.local',
         password_hash('Parent@123', PASSWORD_DEFAULT), '0321-1234567', 'Block 6, Gulshan-e-Iqbal, Karachi']
    );
    $parentId = (int) db()->lastInsertId();

    execute(
        'INSERT INTO children (parent_id, name, date_of_birth, gender, birth_weight, address) VALUES (?,?,?,?,?,?)',
        [$parentId, 'Ali Ahmed', '2024-03-14', 'Male', '3.1 kg', 'Block 6, Gulshan-e-Iqbal, Karachi']
    );
    $childOne = (int) db()->lastInsertId();
    execute(
        'INSERT INTO children (parent_id, name, date_of_birth, gender, birth_weight, address) VALUES (?,?,?,?,?,?)',
        [$parentId, 'Zara Ahmed', '2025-08-02', 'Female', '2.8 kg', 'Block 6, Gulshan-e-Iqbal, Karachi']
    );
    $childTwo = (int) db()->lastInsertId();

    /* --- Hospital account + hospital profile --- */
    execute(
        'INSERT INTO users (role, name, email, password, phone, address) VALUES (?,?,?,?,?,?)',
        ['hospital', 'City Care Hospital', 'hospital@vms.local',
         password_hash('Hospital@123', PASSWORD_DEFAULT), '021-34567890', 'Main Shahrah-e-Faisal, Karachi']
    );
    $hospitalUser = (int) db()->lastInsertId();
    execute(
        'INSERT INTO hospitals (user_id, name, address, location, phone, email) VALUES (?,?,?,?,?,?)',
        [$hospitalUser, 'City Care Hospital', 'Main Shahrah-e-Faisal, Karachi', 'Karachi', '021-34567890', 'hospital@vms.local']
    );
    $hospitalId = (int) db()->lastInsertId();

    execute(
        'INSERT INTO hospitals (user_id, name, address, location, phone, email) VALUES (?,?,?,?,?,?)',
        [null, 'Jinnah Vaccination Centre', 'M.A. Jinnah Road, Saddar, Karachi', 'Karachi', '021-99201122', 'info@jvc.pk']
    );
    $hospitalTwo = (int) db()->lastInsertId();

    execute(
        'INSERT INTO hospitals (user_id, name, address, location, phone, email) VALUES (?,?,?,?,?,?)',
        [null, 'Liaquat Child Clinic', 'University Road, Peshawar', 'Peshawar', '091-5551234', 'contact@lcc.pk']
    );

    /* --- Vaccine catalogue --- */
    $vaccines = [
        ['BCG',            'Bacillus Calmette-Guérin (tuberculosis)',      0,   12,  1, 1],
        ['OPV',            'Oral Polio Vaccine',                           0,   60,  4, 1],
        ['Pentavalent',    'Diphtheria, Tetanus, Pertussis, Hep-B, Hib',   2,   18,  3, 1],
        ['Rotavirus',      'Rotavirus gastroenteritis',                    2,   12,  2, 1],
        ['Pneumococcal',   'PCV - pneumococcal conjugate',                 2,   18,  3, 1],
        ['Measles',        'Measles, Mumps, Rubella (MMR)',                9,   18,  2, 1],
        ['Hepatitis B',    'Hepatitis-B vaccine',                          0,   60,  3, 1],
        ['Typhoid',        'Typhoid conjugate vaccine',                    6,   120, 2, 1],
        ['Varicella',      'Chickenpox vaccine',                          12,   60,  2, 0], // demo unavailable item
        ['Rabies',         'Post-exposure rabies prophylaxis',             0,   500, 3, 1],
    ];
    $vaccineIds = [];
    foreach ($vaccines as $v) {
        execute(
            'INSERT INTO vaccines (name, description, min_age_months, max_age_months, doses_required, available) VALUES (?,?,?,?,?,?)',
            $v
        );
        $vaccineIds[$v[0]] = (int) db()->lastInsertId();
    }

    /* --- Sample vaccination history + upcoming schedule --- */
    execute(
        'INSERT INTO vaccination_records (child_id, vaccine_id, hospital_id, dose_no, scheduled_date, given_date, status, notes) VALUES (?,?,?,?,?,?,?,?)',
        [$childOne, $vaccineIds['BCG'], $hospitalId, 1, '2024-04-14', '2024-04-16', 'vaccinated', 'Given on schedule']
    );
    execute(
        'INSERT INTO vaccination_records (child_id, vaccine_id, hospital_id, dose_no, scheduled_date, given_date, status, notes) VALUES (?,?,?,?,?,?,?,?)',
        [$childOne, $vaccineIds['OPV'], $hospitalId, 1, '2024-05-14', '2024-05-15', 'vaccinated', 'Dose 1 of 4']
    );
    execute(
        'INSERT INTO vaccination_records (child_id, vaccine_id, hospital_id, dose_no, scheduled_date, status) VALUES (?,?,?,?,?,?)',
        [$childOne, $vaccineIds['Measles'], $hospitalId, 1, date('Y-m-d', strtotime('+18 days')), 'scheduled']
    );
    execute(
        'INSERT INTO vaccination_records (child_id, vaccine_id, hospital_id, dose_no, scheduled_date, status) VALUES (?,?,?,?,?,?)',
        [$childTwo, $vaccineIds['Pentavalent'], $hospitalId, 1, date('Y-m-d', strtotime('+6 days')), 'scheduled']
    );

    /* --- One pending request for the admin demo --- */
    execute(
        'INSERT INTO appointment_requests (parent_id, child_id, vaccine_id, hospital_id, preferred_date, message, status) VALUES (?,?,?,?,?,?,?)',
        [$parentId, $childTwo, $vaccineIds['Rotavirus'], $hospitalTwo,
         date('Y-m-d', strtotime('+10 days')), 'First dose for Zara, please confirm slot.', 'pending']
    );

    $summary[] = 'Demo data seeded (1 admin, 1 parent, 2 hospitals, 10 vaccines, records & 1 request).';
    $summary[] = 'Login credentials — admin@vms.local / Admin@123 · parent@vms.local / Parent@123 · hospital@vms.local / Hospital@123';
} elseif ($installed) {
    $summary[] = 'Existing data detected - demo seed skipped.';
}

/* -------------------------------------------------------------
 * 3. Result page
 * ------------------------------------------------------------- */
$pageTitle = 'Installation';
require __DIR__ . '/../src/layout.php';
public_header('Installation');
echo '<section class="auth-shell"><div class="auth-card" style="max-width:620px">';
echo '<div class="brand-mark" style="margin-bottom:18px">' . svg_logo() . '</div>';
echo '<h1 style="font-size:26px;margin:0 0 6px">Vaccination Management System</h1>';
echo '<p class="muted" style="margin-bottom:18px">Database installer</p>';

if (isset($error)) {
    echo '<div class="alert alert-error"><span>' . e($error) . '</span></div>';
}
foreach ($summary as $line) {
    echo '<div class="alert alert-success"><span>' . e($line) . '</span></div>';
}

if ($installed) {
    echo '<div class="btn-row" style="margin-top:14px">';
    echo '<a class="btn btn-primary" href="' . e(APP_URL) . '/public/login.php">Go to login</a>';
    echo '<a class="btn btn-ghost" href="' . e(APP_URL) . '/public/index.php">View website</a>';
    echo '</div>';
}
echo '</div></section>';
public_footer();
