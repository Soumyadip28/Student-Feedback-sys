<?php
require_once __DIR__ . '/_helpers.php';
$rows = student_feedback_rows($pdo, student_id());
$pageTitle = 'My Feedback';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_navigation.php';
?>
<div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-2">
<div><h3 class="fw-bold mb-1">My Feedback</h3><p class="text-body-secondary mb-0">Track your submitted course evaluations.</p></div>
<a class="btn btn-outline-primary" href="<?= BASE_URL ?>student/catalog.php">Browse Courses</a></div>
<div class="card shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
<thead><tr><th>Course</th><th>Code</th><th>Instructor</th><th>Submitted</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php if (!$rows): ?><tr><td colspan="6" class="text-center py-4 text-body-secondary">No feedback submitted yet.</td></tr><?php endif; ?>
<?php foreach ($rows as $row): ?>
<tr><td><?= student_escape($row['course_name']) ?></td><td><?= student_escape($row['course_code']) ?></td><td><?= student_escape($row['teacher_name']) ?></td><td><?= student_escape($row['submitted_at']) ?></td>
<td><span class="badge text-bg-<?= student_status_class($row['status']) ?>"><?= student_escape(ucfirst($row['status'])) ?></span></td>
<td><a class="btn btn-sm btn-outline-primary" href="feedback_detail.php?id=<?= (int) $row['feedback_id'] ?>">View Details</a> <a class="btn btn-sm btn-outline-secondary" href="download_feedback.php?id=<?= (int) $row['feedback_id'] ?>">Download</a></td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
<a class="btn btn-link px-0 mt-3" href="dashboard.php">Back to Dashboard</a>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
