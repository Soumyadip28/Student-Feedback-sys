<?php
require_once __DIR__ . '/_helpers.php';

$stmt = $pdo->prepare("SELECT name, email, phone, student_number, department, semester, section FROM users WHERE user_id = ? AND role = 'student' AND is_verified = 1");
$stmt->execute([student_id()]);
$student = $stmt->fetch();
if (!$student) { http_response_code(403); exit('Student account is unavailable.'); }
$name = $student['name'];
$phone = (string) $student['phone'];
$errors = [];
$action = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    if (!student_post_token_valid()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    } elseif ($action === 'profile') {
        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $phone = is_string($_POST['phone'] ?? null) ? trim($_POST['phone']) : '';
        if (!preg_match('/^[^\p{Cc}]{1,100}$/uD', $name)) $errors[] = 'Enter a name containing 1 to 100 characters.';
        if ($phone !== '' && !preg_match('/^\+?[0-9]{7,14}$/D', $phone)) {
            // Up to 15 digits without a country-code plus sign.
            if (!preg_match('/^[0-9]{7,15}$/D', $phone)) $errors[] = 'Use 7–15 digits, or + followed by 7–14 digits.';
        }
        if (!$errors) {
            try {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE user_id = ? AND role = 'student' AND is_verified = 1");
                $stmt->execute([$name, $phone === '' ? null : $phone, student_id()]);
                $_SESSION['name'] = $name;
                set_flash('success', 'Your profile was updated successfully.');
                student_redirect('profile.php');
            } catch (PDOException $e) {
                error_log('Student profile update: ' . $e->getMessage());
                $errors[] = 'Unable to update your profile. Please try again.';
            }
        }
    } elseif ($action === 'password') {
        $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        $new = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
        if ($current === '') $errors[] = 'Enter your current password.';
        if (!preg_match('/^.{6,}$/usD', $new) || strlen($new) > 72 || str_contains($new, "\0")) $errors[] = 'Use at least 6 characters and follow the maximum length explained below. Remove any invalid characters.';
        if ($new !== $confirm) $errors[] = 'The new passwords do not match.';
        if ($new === $current) $errors[] = 'Choose a different password.';
        if (!$errors) {
            try {
                $stmt = $pdo->prepare("SELECT password FROM users WHERE user_id = ? AND role = 'student' AND is_verified = 1");
                $stmt->execute([student_id()]);
                $hash = $stmt->fetchColumn();
                if (!$hash || !password_verify($current, $hash)) {
                    $errors[] = 'The current password is incorrect.';
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ? AND role = 'student' AND is_verified = 1 AND BINARY password = ?");
                    $stmt->execute([password_hash($new, PASSWORD_DEFAULT), student_id(), $hash]);
                    if ($stmt->rowCount() !== 1) {
                        $errors[] = 'Your account changed. Refresh and try again.';
                    } else {
                        session_regenerate_id(true);
                        unset($_SESSION['csrf_token']);
                        set_flash('success', 'Your password was changed successfully.');
                        student_redirect('profile.php');
                    }
                }
            } catch (Throwable $e) {
                error_log('Student password update: ' . $e->getMessage());
                $errors[] = 'Unable to change your password. Please try again.';
            }
        }
    } else {
        $errors[] = 'Invalid profile action.';
    }
}

$pageTitle = 'My Profile';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_navigation.php';
?>
<div class="mb-4">
    <div class="small text-uppercase fw-semibold text-primary mb-2">Account settings</div>
    <h1 class="h3 fw-bold mb-1">My Profile</h1>
    <p class="text-body-secondary mb-0">Manage your contact details and account security.</p>
</div>
<?php if ($errors): ?>
<div class="alert alert-danger" role="alert"><p class="fw-semibold mb-1">Please review the following:</p><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= student_escape($error) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<div class="row g-3 g-xl-4 student-profile">
    <div class="col-lg-4">
        <section class="card shadow-sm mb-3"><div class="card-body p-3 p-md-4">
            <div class="profile-avatar mb-3" aria-hidden="true"><?= icon('student', 'app-icon') ?></div>
            <h2 class="h5 fw-semibold text-break"><?= student_escape($student['name']) ?></h2>
            <p class="small text-body-secondary text-break"><?= student_escape($student['email']) ?></p>
            <div class="d-flex flex-wrap gap-2"><span class="profile-role">Student</span><span class="portal-status portal-status-success">Verified</span></div>
            <hr class="my-4">
            <h3 class="h6 fw-semibold mb-1">Academic information</h3>
            <p class="small text-body-secondary mb-3">Managed by your institution</p>
            <dl class="profile-academic mb-0">
                <?php foreach (['Roll / registration number' => $student['student_number'], 'Department' => strtoupper((string) $student['department']), 'Semester' => $student['semester'], 'Section' => $student['section']] as $label => $value): ?>
                <div><dt class="small text-body-secondary"><?= student_escape($label) ?></dt><dd class="mb-0 fw-medium text-break"><?= student_escape($value ?: 'Not provided') ?></dd></div>
                <?php endforeach; ?>
            </dl>
            <div class="profile-note mt-3"><strong class="small">Need a correction?</strong><p class="small text-body-secondary mb-0 mt-1">Contact your administrator to update your academic details or email address.</p></div>
        </div></section>
    </div>
    <div class="col-lg-8">
        <section class="card shadow-sm mb-3"><div class="card-body p-3 p-md-4">
            <div class="profile-section-label mb-2">CONTACT DETAILS</div>
            <h2 class="h5 fw-semibold mb-1">Personal information</h2>
            <p class="small text-body-secondary mb-3">Update your display name and optional contact number.</p>
            <form method="post">
                <input type="hidden" name="action" value="profile">
                <input type="hidden" name="csrf_token" value="<?= student_escape(csrf_token()) ?>">
                <div class="mb-3"><label for="name" class="form-label">Full name</label>
                    <input id="name" name="name" class="form-control" autocomplete="name" maxlength="100" required value="<?= student_escape($name) ?>"></div>
                <div class="mb-3"><label for="phone" class="form-label">Phone number <span class="text-body-secondary small">(optional)</span></label>
                    <input type="tel" id="phone" name="phone" class="form-control" autocomplete="tel" maxlength="15" value="<?= student_escape($phone) ?>" aria-describedby="phone-help">
                    <div id="phone-help" class="form-text">Use 7–15 digits, or + followed by 7–14 digits. Leave blank if not needed.</div></div>
                <button class="btn btn-primary" type="submit">Save changes</button>
            </form>
        </div></section>
        <section class="card shadow-sm"><div class="card-body p-3 p-md-4">
            <div class="profile-section-label mb-2">ACCOUNT SECURITY</div>
            <h2 class="h5 fw-semibold mb-1">Change password</h2>
            <p class="small text-body-secondary mb-3">Verify your current password before setting a new one.</p>
            <form method="post" id="student-password-form">
                <input type="hidden" name="action" value="password">
                <input type="hidden" name="username" autocomplete="username" value="<?= student_escape($student['email']) ?>">
                <input type="hidden" name="csrf_token" value="<?= student_escape(csrf_token()) ?>">
                <?php foreach (['current_password' => 'Current password','new_password' => 'New password','confirm_password' => 'Confirm new password'] as $field => $label): ?>
                <div class="mb-3"><label for="<?= $field ?>" class="form-label"><?= $label ?></label>
                    <div class="input-group">
                        <input class="form-control" type="password" id="<?= $field ?>" name="<?= $field ?>" required autocomplete="<?= $field === 'current_password' ? 'current-password' : 'new-password' ?>" <?= $field !== 'current_password' ? ($field === 'new_password' ? 'minlength="6" maxlength="72" aria-describedby="password-help password-guidance"' : 'minlength="6" maxlength="72" aria-describedby="password-help password-match"') : '' ?>>
                        <button type="button" class="btn btn-outline-secondary d-none password-toggle" data-target="<?= $field ?>" aria-controls="<?= $field ?>" aria-pressed="false" aria-label="Show or hide <?= strtolower($label) ?>">Show</button>
                    </div>
                    <?php if ($field === 'new_password'): ?>
                    <div id="password-guidance" class="profile-password-guidance mt-2" hidden>
                        <div class="d-flex flex-wrap justify-content-between gap-2 small"><strong>Password length</strong><span id="password-length" class="portal-number">0 characters</span></div>
                        <div id="password-length-meter" class="profile-length-track" role="meter" aria-valuemin="0" aria-valuemax="15" aria-valuenow="0" aria-valuetext="0 characters" aria-label="Password length toward recommended 15 characters"><div class="profile-length-fill" aria-hidden="true"></div></div>
                        <p id="password-length-hint" class="small mb-0" role="status"></p>
                    </div>
                    <?php elseif ($field === 'confirm_password'): ?>
                    <p id="password-match" class="small mt-2 mb-0" role="status" hidden></p>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                <p id="password-help" class="form-text mb-3">Use at least 6 characters; 15 or more is recommended. Choose a unique password or passphrase. Up to 72 standard English letters, numbers or common symbols are allowed; some other characters and emojis reduce this limit. Length alone does not guarantee strength.</p>
                <div class="profile-note mb-3"><strong class="small">Security tip</strong><p class="small text-body-secondary mb-0 mt-1">Avoid reusing passwords from other accounts. A password manager can help.</p></div>
                <button class="btn btn-primary" type="submit">Update password</button>
            </form>
        </div></section>
    </div>
</div>
<script src="profile.js" defer></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
