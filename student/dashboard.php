<?php
require_once __DIR__ . '/../includes/auth_check_student.php';
$pageTitle = 'Student Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Student Dashboard</h3>
        <p class="text-body-secondary mb-0">Welcome, <?= htmlspecialchars($_SESSION['name'] ?? 'Student') ?>.</p>
    </div>
    <a href="<?= BASE_URL ?>student/catalog.php" class="btn btn-primary">Browse Course Catalog</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <h5 class="fw-semibold">Your Courses</h5>
        <p class="text-body-secondary mb-3">Find your courses, assigned teachers and feedback status.</p>
        <a href="<?= BASE_URL ?>student/catalog.php" class="btn btn-outline-primary">View Courses</a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
