<?php
/**
 * Host organization registration (FR-12). Creates the organization and its industrial
 * supervisor account, both active at once, and logs the supervisor in so they can post
 * opportunities straight away. The administrator can still deactivate a fake organization later.
 */
require_once __DIR__ . '/includes/auth.php';
start_secure_session();

// Someone already logged in in this tab can still register an organization; it opens in its own session.
$loggedInAs = !empty($_SESSION['user_id']) ? $_SESSION['full_name'] . ' (' . ROLE_LABEL[current_role()] . ')' : null;

$o = ['name' => '', 'sector' => '', 'county' => '', 'address' => '', 'contact_email' => '', 'contact_phone' => ''];
$s = ['full_name' => '', 'position' => '', 'email' => '', 'phone' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($o as $k => $_) { $o[$k] = post_str($k); }
    foreach ($s as $k => $_) { $s[$k] = post_str('sup_' . $k); }
    $s['email'] = strtolower($s['email']);
    $s['phone'] = clean_phone($s['phone']);
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    if (!csrf_valid()) {
        $errors[] = 'Your form expired. Please try again.';
    }
    $errors = array_merge($errors, validate_organization($o));
    if ($s['full_name'] === '' || mb_strlen($s['full_name']) > 100) {
        $errors[] = "Supervisor's full name is required.";
    }
    if (mb_strlen($s['position']) > 80) {
        $errors[] = "Supervisor's position must be 80 characters or fewer.";
    }
    if (!filter_var($s['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($s['email']) > 120) {
        $errors[] = "Please enter a valid email for the supervisor's login.";
    }
    if ($s['phone'] !== '' && !valid_phone($s['phone'])) {
        $errors[] = "Please enter a valid phone number for the supervisor, for example 0712 345 678.";
    }
    if ($problem = password_problem($password, $confirm)) {
        $errors[] = $problem;
    }
    if (!$errors) {
        $exists = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $exists->execute([$s['email']]);
        if ($exists->fetchColumn()) {
            $errors[] = 'An account with this login email already exists. Log in with it, or use another email.';
        }
        $exists = db()->prepare("SELECT 1 FROM organizations WHERE LOWER(TRIM(name)) = LOWER(?) AND status <> 'rejected'");
        $exists->execute([$o['name']]);
        if ($exists->fetchColumn()) {
            $errors[] = 'An organization with this name is already registered. Ask its industrial supervisor for access, or contact the system administrator.';
        }
    }
    if ($errors && ($password !== '' || $confirm !== '')) {
        $errors[] = 'For your security, please type the password again.';
    }

    // Another account is logged in in this tab: open a new session for the new supervisor.
    if (!$errors && $loggedInAs && !move_to_new_slot()) {
        $errors[] = 'Too many accounts are logged in on this browser. Please log out of one of them first.';
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO organizations (name, sector, county, address, contact_email, contact_phone, status, reviewed_at) VALUES (?, ?, ?, ?, ?, ?, 'approved', NOW())")
            ->execute([$o['name'], $o['sector'], $o['county'], $o['address'], $o['contact_email'], $o['contact_phone']]);
        $orgId = (int) $pdo->lastInsertId();

        $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, 'industrial', 'active')")
            ->execute([$s['full_name'], $s['email'], $s['phone'], password_hash($password, PASSWORD_DEFAULT)]);
        $userId = (int) $pdo->lastInsertId();

        $pdo->prepare('INSERT INTO ind_supervisors (user_id, org_id, position) VALUES (?, ?, ?)')
            ->execute([$userId, $orgId, $s['position']]);
        $pdo->commit();
        log_action('host_registered', $o['name'] . ' (' . $s['email'] . ')', $userId);

        start_user_session($userId, $s['full_name'], 'industrial');
        flash('Welcome, ' . $s['full_name'] . '! ' . $o['name'] . ' is registered. You can now post attachment opportunities.');
        redirect('/industrial/index.php');
    }
}

$page_title = 'Register your organization';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <section class="page-banner page-banner-host rounded-4 text-white mb-4">
            <p class="text-uppercase small fw-semibold landing-eyebrow mb-1"><i class="bi bi-buildings me-1"></i>Host organizations</p>
            <h1 class="h3 fw-bold mb-1">Register your organization</h1>
            <p class="mb-0 landing-lead">Host organizations can register to post attachment opportunities for students.
                Your account is ready as soon as you register, and the opportunities you post are shown to students straight away.</p>
        </section>

            <div class="alert alert-light border small">
                <i class="bi bi-arrow-left me-1"></i>Not registering an organization?
                <a href="<?= BASE_URL ?>/signup.php">Choose another account type</a>
            </div>
            <?php show_errors($errors); ?>
            <form method="post" class="card shadow-sm" novalidate>
                <?= csrf_field() ?>
                <div class="card-body">
                    <h2 class="h5 mb-3">Organization details</h2>
                    <?php require __DIR__ . '/includes/organization_fields.php'; ?>

                    <h2 class="h5 mt-4 mb-3">Industrial supervisor (login account)</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="sup_full_name">Full name</label>
                            <input class="form-control" id="sup_full_name" name="sup_full_name" maxlength="100" value="<?= e($s['full_name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="sup_position">Position</label>
                            <input class="form-control" id="sup_position" name="sup_position" maxlength="80" value="<?= e($s['position']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="sup_email">Email (used to log in)</label>
                            <input type="email" class="form-control" id="sup_email" name="sup_email" maxlength="120" value="<?= e($s['email']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="sup_phone">Phone</label>
                            <input class="form-control" id="sup_phone" name="sup_phone" maxlength="20" value="<?= e($s['phone']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password">Password</label>
                            <input type="password" class="form-control" id="password" name="password" autocomplete="new-password" required>
                            <div class="form-text">At least 8 characters, with letters and numbers.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password_confirm">Confirm password</label>
                            <input type="password" class="form-control" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-between">
                    <a href="<?= BASE_URL ?>/login.php" class="btn btn-link">Back to login</a>
                    <button type="submit" class="btn btn-siams">Submit registration</button>
                </div>
            </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
