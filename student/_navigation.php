<?php
// Student-only navigation; shared site navigation remains unchanged.
$studentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$activePage = match ($studentPage) {
    'feedback_submit.php' => 'catalog.php',
    'feedback_detail.php' => 'my_feedback.php',
    default => $studentPage
};
// Use a content-based version so changed CSS receives a fresh browser cache key.
$studentPortalCssPath = __DIR__ . '/portal.css';
$studentPortalCssVersion = is_readable($studentPortalCssPath) ? hash_file('sha256', $studentPortalCssPath) : false;
?>
<link rel="stylesheet" href="<?= BASE_URL ?>student/portal.css<?= $studentPortalCssVersion ? '?v=' . $studentPortalCssVersion : '' ?>">
<nav aria-label="Student portal" class="student-portal-nav mb-4">
    <ul class="nav flex-wrap gap-1 gap-md-2">
        <?php foreach (['dashboard.php' => 'Overview', 'catalog.php' => 'Course Catalog', 'my_feedback.php' => 'My Feedback', 'profile.php' => 'My Profile'] as $path => $label): ?>
            <li class="nav-item"><a class="nav-link <?= $activePage === $path ? 'active' : 'text-body-secondary' ?>" <?= $activePage === $path ? 'aria-current="page"' : '' ?> href="<?= BASE_URL ?>student/<?= $path ?>"><?= $label ?></a></li>
        <?php endforeach; ?>
    </ul>
</nav>
