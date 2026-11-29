<?php
/**
 * Student dashboard: the student's own attachment journey.
 * It has its own "campus" look (teal theme, progress ring and step tracker),
 * so it is easy to tell apart from the host organization's dashboard.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard.php';
require_role('student');

$stmt = db()->prepare('SELECT student_id, reg_no, programme, year_of_study FROM students WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch() ?: ['student_id' => 0, 'reg_no' => '', 'programme' => '', 'year_of_study' => ''];
$sid = [$student['student_id']];

$stmt = db()->prepare(
    'SELECT p.placement_id, p.status, o.name AS org_name FROM placements p
     JOIN organizations o ON o.org_id = p.org_id
     WHERE p.student_id = ? AND p.status <> \'rejected\'
     ORDER BY FIELD(p.status, \'ongoing\', \'approved\', \'completed\', \'pending\'), p.created_at DESC
     LIMIT 1'
);
$stmt->execute($sid);
$placement = $stmt->fetch();

$applications = count_of('SELECT COUNT(*) FROM applications WHERE student_id = ?', $sid);
$entries      = count_of('SELECT COUNT(*) FROM logbook_entries l JOIN placements p ON p.placement_id = l.placement_id WHERE p.student_id = ?', $sid);
$confirmed    = count_of('SELECT COUNT(*) FROM logbook_entries l JOIN placements p ON p.placement_id = l.placement_id WHERE p.student_id = ? AND l.confirmed = 1', $sid);
$documents    = count_of('SELECT COUNT(*) FROM documents WHERE student_id = ?', $sid);
$scores       = $placement ? count_of('SELECT COUNT(DISTINCT component) FROM evaluations WHERE placement_id = ?', [$placement['placement_id']]) : 0;

$placed = $placement && in_array($placement['status'], ['approved', 'ongoing', 'completed'], true);

// The five stages of the attachment, and how far the student has come.
$journey = [
    ['bi-send', 'Apply', 'Send applications', $applications > 0],
    ['bi-building-check', 'Accepted', 'An organization accepts you', (bool) $placement],
    ['bi-patch-check', 'Approved', 'The attachment office approves', $placed],
    ['bi-journal-text', 'Logbook', 'Weekly entries', $placed && $entries > 0],
    ['bi-award', 'Final mark', 'All three assessments', $scores >= 3],
];
$done    = count(array_filter(array_column($journey, 3)));
$percent = (int) round($done / count($journey) * 100);
$current = $done < count($journey) ? $done : null;   // index of the stage to work on now

// Newest opportunities, shown to students who are not yet placed.
require_once __DIR__ . '/../includes/opportunities.php';
$latest = $placed ? [] : array_slice(search_open_opportunities(['sort' => 'newest'])['rows'], 0, 3);

$initials = strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($_SESSION['full_name'])), 0, 2))));

$page_title = 'Student dashboard';
require __DIR__ . '/../includes/header.php';
?>
<section class="student-hero rounded-4 mb-4">
    <div class="d-flex flex-wrap align-items-center gap-4 position-relative">
        <div class="student-avatar" aria-hidden="true"><?= e($initials) ?></div>
        <div class="flex-grow-1">
            <p class="student-eyebrow mb-1"><i class="bi bi-mortarboard me-1"></i>Student · <?= date('l, j F Y') ?></p>
            <h1 class="h2 fw-bold mb-1"><?= greeting() ?>, <?= e($_SESSION['full_name']) ?></h1>
            <p class="mb-0 student-lead">
                <?= e($student['reg_no']) ?> · <?= e($student['programme']) ?><?= $student['year_of_study'] ? ' · Year ' . (int) $student['year_of_study'] : '' ?>
            </p>
        </div>
        <div class="progress-ring" style="--p: <?= $percent ?>" role="img" aria-label="Attachment progress <?= $percent ?> percent">
            <div><strong><?= $percent ?>%</strong><span>of my attachment</span></div>
        </div>
    </div>
</section>
<?php show_flash(); ?>

<div class="card journey-card mb-4">
    <div class="card-body">
        <h2 class="h6 fw-bold text-uppercase journey-title mb-3"><i class="bi bi-signpost-split me-1"></i>My attachment journey</h2>
        <ol class="journey list-unstyled mb-0">
            <?php foreach ($journey as $i => [$icon, $label, $hint, $isDone]): ?>
                <li class="journey-step <?= $isDone ? 'is-done' : ($i === $current ? 'is-current' : '') ?>">
                    <span class="journey-dot"><i class="bi <?= $isDone ? 'bi-check-lg' : $icon ?>" aria-hidden="true"></i></span>
                    <span class="journey-label"><?= e($label) ?></span>
                    <span class="journey-hint"><?= e($hint) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</div>

<?php
// What the student should do next, depending on where they are in the process.
if ($placed) {
    next_step('bi-journal-check', 'Placed at ' . $placement['org_name'],
        'Fill in your logbook every week and upload your documents. Your supervisors will confirm your entries and assess you.',
        'Open my logbook', 'logbook.php', 'success');
} elseif ($placement && $placement['status'] === 'pending') {
    next_step('bi-hourglass-split', 'Waiting for the attachment office',
        $placement['org_name'] . ' has accepted you. The attachment office will now approve your placement.',
        'View my applications', 'applications.php', 'warning');
} elseif ($applications) {
    next_step('bi-send-check', 'Your applications are being considered',
        'Follow their progress under My applications, and keep applying for other opportunities.',
        'View my applications', 'applications.php');
} else {
    next_step('bi-search', 'Find your attachment',
        'Browse the open opportunities and apply for the ones that match your skills.',
        'Find opportunities', 'opportunities.php');
}
?>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['bi-briefcase', $placement ? ucfirst($placement['status']) : 'Not placed', '', 'Placement status', 'applications.php', 'tile-teal'],
        ['bi-send', $applications, '', 'Applications made', 'applications.php', 'tile-blue'],
        ['bi-journal-text', $entries, $entries ? $confirmed . ' confirmed' : '', 'Logbook entries', 'logbook.php', 'tile-violet'],
        ['bi-file-earmark-arrow-up', $documents, '', 'Documents uploaded', 'documents.php', 'tile-coral'],
    ] as [$icon, $value, $sub, $label, $href, $tone]): ?>
        <div class="col-6 col-lg-3">
            <a class="card student-tile <?= $tone ?> h-100 text-decoration-none" href="<?= $href ?>">
                <div class="card-body">
                    <span class="tile-icon"><i class="bi <?= $icon ?>" aria-hidden="true"></i></span>
                    <div class="tile-value"><?= e((string) $value) ?><?php if ($sub): ?> <small><?= e($sub) ?></small><?php endif; ?></div>
                    <div class="tile-label"><?= e($label) ?></div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<?php
quick_actions([
    ['bi-search', 'Find opportunities', 'Search open attachment opportunities by keyword, county or sector.', 'opportunities.php'],
    ['bi-send', 'My applications', 'Follow each application and your placement status.', 'applications.php'],
    ['bi-journal-text', 'My logbook', 'Write your weekly logbook entries during the attachment.', 'logbook.php'],
    ['bi-award', 'My results', 'See your assessment scores and final attachment mark.', 'results.php'],
]);
?>

<?php if ($latest): ?>
    <div class="d-flex justify-content-between align-items-end mb-3">
        <h2 class="h5 fw-bold mb-0">New opportunities for you</h2>
        <a class="small" href="opportunities.php">See all<i class="bi bi-arrow-right ms-1"></i></a>
    </div>
    <div class="row g-3 mb-4">
        <?php foreach ($latest as $op): ?>
            <div class="col-md-4">
                <div class="card h-100 opportunity-card">
                    <div class="card-body">
                        <span class="badge text-bg-light border mb-2"><?= e($op['sector']) ?></span>
                        <h3 class="h6 fw-bold mb-1"><?= e($op['title']) ?></h3>
                        <p class="text-muted small mb-0"><i class="bi bi-building me-1"></i><?= e($op['org_name']) ?> · <?= e($op['county']) ?></p>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-between align-items-center small">
                        <span class="text-danger"><i class="bi bi-calendar-event me-1"></i><?= nice_date($op['deadline']) ?></span>
                        <a class="btn btn-sm btn-outline-primary" href="opportunity.php?id=<?= (int) $op['opportunity_id'] ?>">View</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
