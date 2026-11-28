<?php
/**
 * "Create account": the visitor chooses who they are, then fills in the form for that role.
 * Students and host organizations are active at once; university supervisors wait for the
 * administrator to approve them. Coordinator and administrator accounts are made by the administrator.
 */
require_once __DIR__ . '/includes/auth.php';
start_secure_session();

$choices = [
    ['register.php', 'bi-mortarboard', 'Student', 'I am a student looking for an industrial attachment.',
        ['Search and apply for attachment opportunities', 'Fill in the weekly logbook online', 'See your assessment and final mark'],
        'Ready to use at once'],
    ['register_host.php', 'bi-buildings', 'Host organization', 'I represent an organization that takes attachment students.',
        ['Post attachment opportunities', 'Accept or reject applicants', 'Confirm logbooks and assess students'],
        'Ready to use at once'],
    ['register_supervisor.php', 'bi-person-workspace', 'University supervisor', 'I am a lecturer who supervises students on attachment.',
        ['See the students assigned to you', 'Record supervision visits', 'Read logbooks and submit assessments'],
        'Approved by the administrator first'],
];

$page_title = 'Create an account';
require __DIR__ . '/includes/header.php';
?>
<section class="page-banner rounded-4 text-white mb-4">
    <p class="text-uppercase small fw-semibold landing-eyebrow mb-1"><i class="bi bi-person-plus me-1"></i>Create an account</p>
    <h1 class="h3 fw-bold mb-1">Who are you signing up as?</h1>
    <p class="mb-0 landing-lead">Choose your role. You will set your own password, and you log in with your email address and that password.</p>
</section>

<div class="row g-3 mb-4">
    <?php foreach ($choices as [$href, $icon, $title, $intro, $points, $note]): ?>
        <div class="col-md-4">
            <a class="card action-card role-choice h-100 text-decoration-none" href="<?= BASE_URL ?>/<?= $href ?>">
                <div class="card-body d-flex flex-column">
                    <div class="landing-step-icon mb-3"><i class="bi <?= $icon ?>"></i></div>
                    <h2 class="h5 fw-bold mb-1"><?= e($title) ?></h2>
                    <p class="small text-muted mb-3"><?= e($intro) ?></p>
                    <ul class="small mb-3 ps-3">
                        <?php foreach ($points as $p): ?><li><?= e($p) ?></li><?php endforeach; ?>
                    </ul>
                    <div class="mt-auto d-flex justify-content-between align-items-center">
                        <span class="small text-muted"><i class="bi bi-<?= str_starts_with($note, 'Ready') ? 'lightning-charge' : 'hourglass-split' ?> me-1"></i><?= e($note) ?></span>
                        <span class="btn btn-sm btn-siams text-nowrap ms-2">Continue <i class="bi bi-arrow-right"></i></span>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>
<p class="text-center small text-muted mb-0">
    Already have an account? <a href="<?= BASE_URL ?>/login.php">Log in</a>.
    Attachment coordinator accounts are created by the system administrator.
</p>
<?php require __DIR__ . '/includes/footer.php'; ?>
