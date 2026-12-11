<?php
// Student-only navigation; shared site navigation remains unchanged.
$studentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$activePage = match ($studentPage) {
    'feedback_submit.php' => 'catalog.php',
    'feedback_detail.php' => 'my_feedback.php',
    default => $studentPage
};
?>
<nav aria-label="Student portal" class="border-bottom mb-4">
    <ul class="nav nav-underline flex-wrap gap-2 gap-md-4">
        <?php foreach (['dashboard.php' => 'Overview', 'catalog.php' => 'Course Catalog', 'my_feedback.php' => 'My Feedback', 'profile.php' => 'My Profile'] as $path => $label): ?>
            <li class="nav-item"><a class="nav-link <?= $activePage === $path ? 'active' : 'text-body-secondary' ?>" <?= $activePage === $path ? 'aria-current="page"' : '' ?> href="<?= BASE_URL ?>student/<?= $path ?>"><?= $label ?></a></li>
        <?php endforeach; ?>
    </ul>
</nav>
