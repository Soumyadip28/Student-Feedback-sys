<?php
require_once __DIR__ . '/_helpers.php';

$stmt = $pdo->prepare("SELECT name, department, semester, section FROM users WHERE user_id = ? AND role = 'student' AND is_verified = 1");
$stmt->execute([student_id()]);
$student = $stmt->fetch();
if (!$student) { http_response_code(403); exit('Student account is unavailable.'); }

$stmt = $pdo->prepare("SELECT COUNT(*) AS total,
    COALESCE(SUM(status = 'submitted'), 0) AS pending,
    COALESCE(SUM(status = 'reviewed'), 0) AS reviewed,
    COALESCE(SUM(status = 'resolved'), 0) AS resolved
    FROM feedback WHERE student_id = ?");
$stmt->execute([student_id()]);
$stats = $stmt->fetch();

$stmt = $pdo->prepare("SELECT COUNT(*) AS eligible, COUNT(f.feedback_id) AS completed
    FROM course_assignments ca JOIN courses c ON c.course_id = ca.course_id
    JOIN users t ON t.user_id = ca.teacher_id AND t.role = 'teacher' AND t.is_verified = 1
    JOIN users s ON s.user_id = ? AND s.role = 'student' AND s.is_verified = 1
    LEFT JOIN feedback f ON f.assignment_id = ca.assignment_id AND f.student_id = s.user_id
    WHERE TRIM(s.department) <> '' AND TRIM(s.semester) <> '' AND TRIM(s.section) <> ''
      AND LOWER(TRIM(s.department)) = LOWER(TRIM(c.department))
      AND LOWER(TRIM(s.semester)) = LOWER(TRIM(c.semester))
      AND LOWER(TRIM(s.section)) = LOWER(TRIM(c.section))");
$stmt->execute([student_id()]);
$progress = $stmt->fetch();
$eligible = (int) $progress['eligible'];
$completed = (int) $progress['completed'];
$remaining = $eligible - $completed;
$percent = $eligible ? (int) round(100 * $completed / $eligible) : 0;
$recent = student_feedback_rows($pdo, student_id(), true);

$pageTitle = 'Student Dashboard';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_navigation.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="small text-uppercase fw-semibold text-primary mb-2">Student portal</div>
        <h1 class="h3 fw-bold mb-2">Welcome, <?= student_escape($student['name']) ?></h1>
        <p class="text-body-secondary mb-0"><?= student_escape(strtoupper((string) $student['department'])) ?> &middot; <?= student_escape($student['semester']) ?> &middot; Section <?= student_escape($student['section'] ?: 'Not set') ?></p>
    </div>
    <a href="catalog.php" class="btn btn-primary">Browse Course Catalog <span aria-hidden="true">&rarr;</span></a>
</div>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['Feedback submitted', $stats['total'], 'All your submissions', 'primary', '<path d="M6 3h8l4 4v14H6zM14 3v5h4M9 12h6M9 16h6"/>'],
        ['Pending reviews', $stats['pending'], 'Awaiting administrator review', 'warning', '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
        ['Reviewed', $stats['reviewed'], 'Reviewed, awaiting resolution', 'info', '<path d="M3 12s3-6 9-6 9 6 9 6-3 6-9 6-9-6-9-6Z"/><circle cx="12" cy="12" r="2.5"/>'],
        ['Resolved feedback', $stats['resolved'], 'Completed review process', 'success', '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>']
    ] as [$label, $value, $hint, $color, $iconPath]): ?>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card h-100 shadow-sm"><div class="card-body p-3 p-lg-4">
            <div class="d-flex align-items-start justify-content-between gap-2 mb-3"><div class="small fw-semibold text-body-secondary"><?= student_escape($label) ?></div><span class="portal-metric-icon bg-<?= $color ?>-subtle text-<?= $color ?>-emphasis" aria-hidden="true"><svg viewBox="0 0 24 24"><?= $iconPath ?></svg></span></div>
            <div class="h2 fw-bold mb-2" style="font-variant-numeric: tabular-nums"><?= (int) $value ?></div>
            <div class="small text-body-secondary"><?= student_escape($hint) ?></div>
        </div></div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <section class="card h-100 shadow-sm"><div class="card-body p-4">
            <div class="d-flex align-items-start justify-content-between gap-3">
                <div><h2 class="h5 fw-semibold">Feedback completion</h2>
                    <p class="text-body-secondary small">Your current department, semester and section</p></div>
                <span class="h3 fw-bold text-primary"><?= $percent ?>%</span>
            </div>
            <div class="d-flex justify-content-between small mb-2"><span><?= $completed ?> of <?= $eligible ?> assignments completed</span><span><?= $remaining ?> remaining</span></div>
            <div class="progress mb-3" role="progressbar" aria-label="Feedback completion" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" style="width:<?= $percent ?>%"></div>
            </div>
            <p class="mb-0 text-body-secondary small"><?= !$eligible ? 'No eligible course assignments are available yet.' : ($remaining ? 'Share your experience with your remaining assigned instructors.' : 'You have completed all currently eligible assignments.') ?></p>
        </div></section>
    </div>
    <div class="col-lg-4">
        <section class="card h-100 shadow-sm"><div class="card-body p-4">
            <h2 class="h5 fw-semibold mb-3">Quick actions</h2>
            <div class="d-grid gap-2">
                <a class="btn btn-outline-primary text-start d-flex justify-content-between align-items-center gap-2" href="catalog.php">Browse courses<span aria-hidden="true">&rarr;</span></a>
                <a class="btn btn-outline-secondary text-start d-flex justify-content-between align-items-center gap-2" href="my_feedback.php">My feedback history<span aria-hidden="true">&rarr;</span></a>
                <a class="btn btn-outline-secondary text-start d-flex justify-content-between align-items-center gap-2" href="profile.php">Manage my profile<span aria-hidden="true">&rarr;</span></a>
            </div>
        </div></section>
    </div>
</div>

<section class="card shadow-sm">
    <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div><h2 class="h5 fw-semibold mb-1">Recent feedback</h2><p class="small text-body-secondary mb-0">Your latest course evaluations</p></div>
            <a class="btn btn-sm btn-outline-primary" href="my_feedback.php">View all</a>
        </div>
        <?php if (!$recent): ?>
            <div class="text-center py-4 bg-body-tertiary rounded-3">
                <p class="fw-semibold mb-1">No feedback submitted yet</p>
                <p class="small text-body-secondary">Your course evaluations will appear here once submitted.</p>
                <a class="btn btn-primary btn-sm" href="catalog.php">Explore courses</a>
            </div>
        <?php else: ?>
        <div class="table-responsive"><table class="table align-middle table-hover mb-0">
            <thead><tr><th scope="col">Course</th><th scope="col">Instructor</th><th scope="col">Submitted (database time)</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
            <tbody><?php foreach ($recent as $row): ?>
                <tr><td><div class="fw-semibold"><?= student_escape($row['course_name']) ?></div><small class="text-body-secondary"><?= student_escape($row['course_code']) ?></small></td>
                <td><?= student_escape($row['teacher_name']) ?></td>
                <td class="text-nowrap"><?= student_escape(student_display_date($row['submitted_at'])) ?></td>
                <td><span class="portal-status portal-status-<?= student_status_class($row['status']) ?>"><?= student_escape(ucfirst($row['status'])) ?></span></td>
                <td><a class="btn btn-sm btn-outline-primary text-nowrap" href="feedback_detail.php?id=<?= (int) $row['feedback_id'] ?>">View details</a></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
        <?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
