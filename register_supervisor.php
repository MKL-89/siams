<?php
/**
 * University supervisor (lecturer) sign-up. The account is created as "pending": the lecturer
 * cannot log in until the administrator approves it under Users, so nobody can pose as a lecturer.
 */
require_once __DIR__ . '/includes/auth.php';
start_secure_session();

$u = ['full_name' => '', 'email' => '', 'phone' => '', 'staff_no' => '', 'department' => ''];
$errors = [];
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($u as $k => $_) { $u[$k] = post_str($k); }
    $u['email']    = strtolower($u['email']);
    $u['staff_no'] = strtoupper($u['staff_no']);
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    if (!csrf_valid()) {
        $errors[] = 'Your form expired. Please try again.';
    }
    if ($u['full_name'] === '' || mb_strlen($u['full_name']) > 100) {
        $errors[] = 'Full name is required (up to 100 characters).';
    }
    if (!filter_var($u['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($u['email']) > 120) {
        $errors[] = 'Please enter a valid email address.';
    }
    $u['phone'] = clean_phone($u['phone']);
    if ($u['phone'] !== '' && !valid_phone($u['phone'])) {
        $errors[] = 'Please enter a valid phone number, for example 0712 345678.';
    }
    if (!preg_match('#^[A-Z0-9][A-Z0-9/\-]{2,29}$#', $u['staff_no'])) {
        $errors[] = 'Please enter your staff number as it appears on your staff ID.';
    }
    if ($u['department'] === '' || mb_strlen($u['department']) > 120) {
        $errors[] = 'Department is required.';
    }
    if ($problem = password_problem($password, $confirm)) {
        $errors[] = $problem;
    }
    if (!isset($_POST['agree'])) {
        $errors[] = 'Please confirm that the details you have given are correct.';
    }

    if (!$errors) {
        $check = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $check->execute([$u['email']]);
        if ($check->fetchColumn()) {
            $errors[] = 'An account with this email already exists. Please log in instead.';
        }
        $check = db()->prepare('SELECT 1 FROM lecturers WHERE staff_no = ?');
        $check->execute([$u['staff_no']]);
        if ($check->fetchColumn()) {
            $errors[] = 'This staff number already has an account. Contact the attachment office if this is a mistake.';
        }
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, 'lecturer', 'pending')")
            ->execute([$u['full_name'], $u['email'], $u['phone'], password_hash($password, PASSWORD_DEFAULT)]);
        $userId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO lecturers (user_id, staff_no, department) VALUES (?, ?, ?)')
            ->execute([$userId, $u['staff_no'], $u['department']]);
        $pdo->commit();
        log_action('supervisor_registered', $u['staff_no'] . ' (' . $u['email'] . ')', $userId);
        $done = true;
    }
}

$page_title = 'University supervisor sign-up';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <section class="page-banner page-banner-supervisor rounded-4 text-white mb-4">
            <p class="text-uppercase small fw-semibold landing-eyebrow mb-1"><i class="bi bi-person-workspace me-1"></i>University supervisors</p>
            <h1 class="h3 fw-bold mb-1">Create a university supervisor account</h1>
            <p class="mb-0 landing-lead">Lecturers who supervise students on attachment can sign up here. For security, the
                system administrator approves each supervisor account before it can be used.</p>
        </section>

        <?php if ($done): ?>
            <div class="card shadow-sm">
                <div class="card-body p-4 text-center">
                    <div class="landing-step-icon mx-auto mb-3"><i class="bi bi-hourglass-split"></i></div>
                    <h2 class="h5 fw-bold">Your account is waiting for approval</h2>
                    <p class="text-muted mb-3">Thank you, <?= e($u['full_name']) ?>. The administrator will check your details.
                        Once your account is approved, log in with <strong><?= e($u['email']) ?></strong> and the password you chose.</p>
                    <a class="btn btn-siams" href="<?= BASE_URL ?>/login.php"><i class="bi bi-box-arrow-in-right me-1"></i>Go to the login page</a>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-light border small">
                <i class="bi bi-arrow-left me-1"></i>Not a university supervisor?
                <a href="<?= BASE_URL ?>/signup.php">Choose another account type</a>
            </div>
            <?php show_errors($errors); ?>
            <form method="post" class="card shadow-sm" novalidate>
                <?= csrf_field() ?>
                <div class="card-body">
                    <h2 class="h5 mb-3">Personal details</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="full_name">Full name</label>
                            <input class="form-control" id="full_name" name="full_name" maxlength="100" value="<?= e($u['full_name']) ?>" required autocomplete="name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="phone">Phone <span class="text-muted">(optional)</span></label>
                            <input class="form-control" id="phone" name="phone" maxlength="20" value="<?= e($u['phone']) ?>" autocomplete="tel">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label" for="email">University email (used to log in)</label>
                            <input type="email" class="form-control" id="email" name="email" maxlength="120" value="<?= e($u['email']) ?>" required autocomplete="email">
                        </div>
                    </div>

                    <h2 class="h5 mt-4 mb-3">Work details</h2>
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label" for="staff_no">Staff number</label>
                            <input class="form-control" id="staff_no" name="staff_no" maxlength="30" value="<?= e($u['staff_no']) ?>" required>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label" for="department">Department</label>
                            <input class="form-control" id="department" name="department" maxlength="120" value="<?= e($u['department']) ?>" placeholder="e.g. Computer Science" required>
                        </div>
                    </div>

                    <h2 class="h5 mt-4 mb-3">Password</h2>
                    <div class="row g-3">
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

                    <div class="form-check mt-4">
                        <input class="form-check-input" type="checkbox" id="agree" name="agree" value="1">
                        <label class="form-check-label small" for="agree">
                            I confirm that these details are correct and that I am a member of staff of the university.
                        </label>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-between">
                    <a href="<?= BASE_URL ?>/login.php" class="btn btn-link">Already have an account? Log in</a>
                    <button type="submit" class="btn btn-siams"><i class="bi bi-send me-1"></i>Send for approval</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
