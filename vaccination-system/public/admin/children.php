<?php
/**
 * ============================================================
 *  Admin - all child details
 * ============================================================
 *  Lists every registered child with guardian, age and the
 *  next scheduled vaccination date. Searchable live.
 * ============================================================
 */

require_once __DIR__ . '/../../src/auth.php';
require_role('admin');

/* Full child list with guardian + next dose (LEFT JOIN keeps
   children without any record visible). */
$children = fetch_all(
    "SELECT c.*, u.name AS parent_name, u.phone AS parent_phone,
            (SELECT MIN(vr.scheduled_date) FROM vaccination_records vr
              WHERE vr.child_id = c.id AND vr.status = 'scheduled') AS next_date,
            (SELECT COUNT(*) FROM vaccination_records vr
              WHERE vr.child_id = c.id AND vr.status = 'vaccinated') AS doses_done
       FROM children c
       JOIN users u ON u.id = c.parent_id
      ORDER BY c.created_at DESC"
);

dashboard_header('All children', 'Children');
?>

<div class="filter-bar">
    <div class="field grow">
        <label for="childSearch">Search</label>
        <div class="search-box">
            <?= icon('search') ?>
            <input type="text" id="childSearch" data-search-target=".child-row"
                   placeholder="Search by child name, guardian or city...">
        </div>
    </div>
    <div class="field">
        <label>Total records</label>
        <span class="badge badge-neutral"><?= count($children) ?> children</span>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <div>
            <h3>Registered children</h3>
            <span class="muted">Complete profile details, guardianship and dose progress</span>
        </div>
    </div>
    <div class="panel-body tight">
        <div class="table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Child</th>
                    <th>Guardian</th>
                    <th>Age / gender</th>
                    <th>Doses given</th>
                    <th>Next vaccination</th>
                    <th>Registered</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$children): ?>
                    <tr><td colspan="6">
                        <div class="empty"><?= icon('child') ?><strong>No children registered</strong>
                            <span>Parents can add their children after signing up.</span></div>
                    </td></tr>
                <?php else: foreach ($children as $c): ?>
                    <tr class="child-row">
                        <td>
                            <strong><?= e($c['name']) ?></strong>
                            <span class="cell-sub">DOB: <?= e(fmt_date($c['date_of_birth'])) ?><?= $c['birth_weight'] ? ' &middot; ' . e($c['birth_weight']) : '' ?></span>
                        </td>
                        <td>
                            <?= e($c['parent_name']) ?>
                            <span class="cell-sub"><?= e($c['parent_phone']) ?></span>
                        </td>
                        <td>
                            <?= e(age_from($c['date_of_birth'])) ?>
                            <span class="cell-sub"><?= e($c['gender']) ?></span>
                        </td>
                        <td><span class="badge badge-success"><?= (int) $c['doses_done'] ?> given</span></td>
                        <td>
                            <?php if ($c['next_date']): ?>
                                <strong><?= e(fmt_date($c['next_date'])) ?></strong>
                                <span class="cell-sub"><?= max(0, (int) ceil((strtotime($c['next_date']) - time()) / 86400)) ?> days left</span>
                            <?php else: ?>
                                <span class="muted">No upcoming dose</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e(fmt_date($c['created_at'])) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php dashboard_footer(); ?>
