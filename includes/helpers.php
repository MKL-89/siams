<?php
/** General helpers used by forms and list pages. */

/** Kenya's 47 counties, used in organization forms and filters. */
const COUNTIES = [
    'Baringo', 'Bomet', 'Bungoma', 'Busia', 'Elgeyo-Marakwet', 'Embu', 'Garissa', 'Homa Bay',
    'Isiolo', 'Kajiado', 'Kakamega', 'Kericho', 'Kiambu', 'Kilifi', 'Kirinyaga', 'Kisii',
    'Kisumu', 'Kitui', 'Kwale', 'Laikipia', 'Lamu', 'Machakos', 'Makueni', 'Mandera',
    'Marsabit', 'Meru', 'Migori', 'Mombasa', "Murang'a", 'Nairobi', 'Nakuru', 'Nandi',
    'Narok', 'Nyamira', 'Nyandarua', 'Nyeri', 'Samburu', 'Siaya', 'Taita-Taveta', 'Tana River',
    'Tharaka-Nithi', 'Trans Nzoia', 'Turkana', 'Uasin Gishu', 'Vihiga', 'Wajir', 'West Pokot',
];

const SECTORS = [
    'ICT', 'Banking and Finance', 'Government', 'Education', 'Health', 'Manufacturing',
    'Telecommunications', 'Agriculture', 'Non-governmental Organization', 'Other',
];

/** Records an important action in the activity log (FR-27). */
function log_action(string $action, string $details = '', ?int $userId = null): void
{
    db()->prepare('INSERT INTO audit_log (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)')
        ->execute([$userId ?? ($_SESSION['user_id'] ?? null), $action, mb_substr($details, 0, 255), $_SERVER['REMOTE_ADDR'] ?? 'cli']);
}

/** Password rule used everywhere: at least 8 characters with letters and numbers. Returns an error or null. */
function password_problem(string $password, string $confirm): ?string
{
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return 'Password must be at least 8 characters and contain letters and numbers.';
    }
    if ($password !== $confirm) {
        return 'The two passwords do not match.';
    }
    return null;
}

/** Stores a one-time message to show on the next page. */
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash_msg'] = ['text' => $message, 'type' => $type];
}

/** Prints and clears the one-time message, if any. */
function show_flash(): void
{
    if (!empty($_SESSION['flash_msg'])) {
        $m = $_SESSION['flash_msg'];
        echo '<div class="alert alert-' . e($m['type']) . ' alert-dismissible fade show" role="alert">'
            . e($m['text'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
        unset($_SESSION['flash_msg']);
    }
}

/** Trimmed text from the submitted form. */
function post_str(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

/**
 * Phone number as people type it ("0712-345-678", "(0712) 345 678", "+254 712 345678")
 * reduced to digits with an optional leading +, so it is checked and stored the same way.
 */
function clean_phone(string $phone): string
{
    return preg_replace('/[\s\-().]/', '', trim($phone));
}

/** True for a cleaned phone number of 9 to 15 digits, with an optional leading +. */
function valid_phone(string $phone): bool
{
    return (bool) preg_match('/^\+?[0-9]{9,15}$/', $phone);
}

/** Prints a list of validation errors. */
function show_errors(array $errors): void
{
    if ($errors) {
        echo '<div class="alert alert-danger"><ul class="mb-0">';
        foreach ($errors as $err) {
            echo '<li>' . e($err) . '</li>';
        }
        echo '</ul></div>';
    }
}

/** Prints <option> tags for a list, marking the selected value. */
function options(array $items, ?string $selected, string $placeholder = 'Select...'): string
{
    $html = '<option value="">' . e($placeholder) . '</option>';
    foreach ($items as $item) {
        $sel = ($item === $selected) ? ' selected' : '';
        $html .= '<option value="' . e($item) . '"' . $sel . '>' . e($item) . '</option>';
    }
    return $html;
}

/** Bootstrap badge for a status word. */
function status_badge(string $status): string
{
    $colours = [
        'pending' => 'warning text-dark', 'accepted' => 'info text-dark', 'approved' => 'success', 'rejected' => 'danger',
        'open' => 'success', 'closed' => 'secondary', 'active' => 'success', 'inactive' => 'secondary',
        'ongoing' => 'primary', 'completed' => 'dark', 'withdrawn' => 'secondary',
    ];
    return '<span class="badge bg-' . ($colours[$status] ?? 'secondary') . '">' . e(ucfirst($status)) . '</span>';
}

/** Formats a date as e.g. 3 Nov 2026. */
function nice_date(?string $date): string
{
    return $date ? date('j M Y', strtotime($date)) : '—';
}

/**
 * Validates the fields shared by the organization forms. Returns a list of errors.
 * Also tidies the values in $o: the phone number is cleaned and the email lower-cased.
 */
function validate_organization(array &$o): array
{
    $o['contact_phone'] = clean_phone($o['contact_phone']);
    $o['contact_email'] = strtolower($o['contact_email']);
    $errors = [];
    if ($o['name'] === '' || mb_strlen($o['name']) > 150) {
        $errors[] = 'Organization name is required (maximum 150 characters).';
    }
    if (!in_array($o['sector'], SECTORS, true)) {
        $errors[] = 'Please choose a sector.';
    }
    if (!in_array($o['county'], COUNTIES, true)) {
        $errors[] = 'Please choose a county.';
    }
    if (mb_strlen($o['address']) > 200) {
        $errors[] = 'Address must be 200 characters or fewer.';
    }
    if (!filter_var($o['contact_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid contact email.';
    }
    if (!valid_phone($o['contact_phone'])) {
        $errors[] = 'Please enter a valid contact phone number, for example 0712 345 678 or +254 712 345 678.';
    }
    return $errors;
}
