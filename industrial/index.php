<?php
/**
 * Host organization (industrial supervisor) dashboard.
 * It has its own "company" look: an organization header, a recruitment pipeline and the
 * organization's opportunities, so it is easy to tell apart from the student dashboard.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard.php';
require_once __DIR__ . '/../includes/opportunity_list_helpers.php';
require_role('industrial');

$stmt = db()->prepare(
    'SELECT i.ind_sup_id, i.org_id, i.position, o.name AS org_name, o.sector, o.county
     FROM ind_supervisors i JOIN organizations o ON o.org_id = i.org_id
     WHERE i.user_id = ?'
);
$stmt->execute([$_SESSION['user_id']]);
$profile = $stmt->fetch() ?: ['ind_sup_id' => 0, 'org_id' => 0, 'position' => '', 'org_name' => 'Organization not set', 'sector' => '', 'county' => ''];

$students    = count_of('SELECT COUNT(*) FROM placements WHERE ind_sup_id = ?', [$profile['ind_sup_id']]);
// Placed students this supervisor has not yet assessed (the assessment is their final mark).
$to_assess   = count_of(
    "SELECT COUNT(*) FROM placements p
     LEFT JOIN evaluations e ON e.placement_id = p.placement_id AND e.component = 'industrial'
     WHERE p.ind_sup_id = ? AND p.status IN ('approved','ongoing','completed') AND e.evaluation_id IS NULL",
    [$profile['ind_sup_id']]
);
$open_opps   = count_of("SELECT COUNT(*) FROM opportunities WHERE org_id = ? AND status = 'open' AND (deadline IS NULL OR deadline >= CURDATE())", [$profile['org_id']]);
$applicants  = count_of(
    "SELECT COUNT(*) FROM applications a JOIN opportunities op ON op.opportunity_id = a.opportunity_id
     WHERE op.org_id = ? AND a.status = 'pending'",
    [$profile['org_id']]
);

// The organization's opportunities, newest first, with how many students applied and were accepted.
$stmt = db()->prepare(
    "SELECT op.opportunity_id, op.title, op.slots, op.deadline, op.status,
            SUM(a.status = 'pending') AS waiting,
            SUM(a.status IN ('accepted', 'approved')) AS taken
     FROM opportunities op LEFT JOIN applications a ON a.opportunity_id = op.opportunity_id
     WHERE op.org_id = ?
     GROUP BY op.opportunity_id
     ORDER BY op.status = 'open' DESC, op.created_at DESC, op.opportunity_id DESC
     LIMIT 6"
);
$stmt->execute([$profile['org_id']]);
$opps = $stmt->fetchAll();

$page_title = 'Industrial supervisor dashboard';
require __DIR__ . '/../includes/header.php';
?>
<section class="org-hero rounded-4 text-white mb-4">
    <div class="d-flex flex-wrap align-items-center gap-4 position-relative">
        <div class="org-badge org-badge-xl <?= org_badge_class($profile['org_name']) ?>" aria-hidden="true"><?= e(org_initials($profile['org_name'])) ?></div>
        <div class="flex-grow-1 min-w-0">
            <p class="text-uppercase small fw-semibold landing-eyebrow mb-1"><i class="bi bi-buildings me-1"></i>Host organization</p>
            <h1 class="h2 fw-bold mb-2"><?= e($profile['org_name']) ?></h1>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($profile['sector']): ?><span class="opp-chip opp-chip-hero"><i class="bi bi-tag"></i><?= e($profile['sector']) ?></span><?php endif; ?>
                <?php if ($profile['county']): ?><span class="opp-chip opp-chip-hero"><i class="bi bi-geo-alt"></i><?= e($profile['county']) ?></span><?php endif; ?>
                <span class="opp-chip opp-chip-hero"><i class="bi bi-person-badge"></i><?= e($_SESSION['full_name']) ?><?= $profile['position'] ? ', ' . e($profile['position']) : '' ?></span>
            </div>
        </div>
        <a class="btn btn-light btn-lg fw-semibold" href="opportunity_form.php"><i class="bi bi-plus-circle me-1"></i>Post an opportunity</a>
    </div>
</section>
<?php show_flash(); ?>

<h2 class="h6 fw-bold text-uppercase pipeline-title mb-3"><i class="bi bi-diagram-3 me-1"></i>Recruitment pipeline</h2>
<div class="pipeline mb-4">
    <?php foreach ([
        ['bi-briefcase', $open_opps, 'Open opportunities', 'opportunities.php', false],
        ['bi-person-lines-fill', $applicants, 'Applicants waiting', 'applicants.php', $applicants > 0],
        ['bi-people', $students, 'Students I supervise', 'students.php', false],
        ['bi-clipboard-check', $to_assess, 'Students to assess', 'assess.php', $to_assess > 0],
    ] as [$icon, $value, $label, $href, $alert]): ?>
        <a class="pipeline-stage<?= $alert ? ' needs-action' : '' ?>" href="<?= $href ?>">
            <span class="pipeline-icon"><i class="bi <?= $icon ?>" aria-hidden="true"></i></span>
            <span class="pipeline-value"><?= (int) $value ?></span>
            <span class="pipeline-label"><?= e($label) ?></span>
        </a>
    <?php endforeach; ?>
</div>

<?php
if ($applicants) {
    next_step('bi-person-lines-fill', $applicants . ' applicant' . ($applicants === 1 ? '' : 's') . ' waiting for your decision',
        'Review the students who applied for your opportunities and accept or decline them.', 'Review applicants', 'applicants.php', 'warning');
} elseif ($to_assess) {
    next_step('bi-clipboard-check', $to_assess . ' student' . ($to_assess === 1 ? '' : 's') . ' to assess',
        'Give each student a score out of 100 with comments. Your assessment is the student\'s final attachment mark.', 'Assess students', 'assess.php', 'warning');
} elseif (!$open_opps) {
    next_step('bi-plus-circle', 'Post your first opportunity',
        'Tell students what attachment places you offer. Your opportunity is shown to students straight away.', 'Post an opportunity', 'opportunity_form.php');
}
?>

<div class="card org-opps mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-briefcase me-1"></i>Our attachment opportunities</h2>
        <a class="small" href="opportunities.php">Manage all<i class="bi bi-arrow-right ms-1"></i></a>
    </div>
    <?php if (!$opps): ?>
        <div class="card-body text-muted small">You have not posted any opportunities yet.
            <a href="opportunity_form.php">Post your first opportunity</a>.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Opportunity</th><th>Places filled</th><th>Waiting</th><th>Apply by</th><th class="text-end"></th></tr></thead>
                <tbody>
                <?php foreach ($opps as $op):
                    $filled = min((int) $op['taken'], (int) $op['slots']);
                    $pct = $op['slots'] ? (int) round($filled / $op['slots'] * 100) : 0; ?>
                    <tr>
                        <td><div class="fw-semibold"><?= e($op['title']) ?></div><?= status_badge($op['status']) ?></td>
                        <td style="min-width: 9rem">
                            <div class="small mb-1"><?= $filled ?> of <?= (int) $op['slots'] ?></div>
                            <div class="progress slots-bar" role="progressbar" aria-label="Places filled" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: <?= $pct ?>%"></div>
                            </div>
                        </td>
                        <td><?= (int) $op['waiting'] ? '<span class="badge bg-warning text-dark">' . (int) $op['waiting'] . ' new</span>' : '<span class="text-muted small">None</span>' ?></td>
                        <td class="small"><?= nice_date($op['deadline']) ?></td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="applicants.php">Applicants</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
quick_actions([
    ['bi-plus-circle', 'Post an opportunity', 'Add a new attachment opportunity for students to apply for.', 'opportunity_form.php'],
    ['bi-person-lines-fill', 'Applicants', 'Accept or decline students who applied.', 'applicants.php'],
    ['bi-people', 'My students', 'See your students on attachment and the documents they uploaded.', 'students.php'],
    ['bi-clipboard-check', 'Assessments', 'Score each student out of 100 at the end of the attachment.', 'assess.php'],
], 'Supervisor tools');
?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
