<?php
require_once __DIR__ . '/_helpers.php';
$rows = student_feedback_rows($pdo, student_id());
$counts = ['submitted' => 0, 'reviewed' => 0, 'resolved' => 0];
foreach ($rows as $row) {
    if (isset($counts[$row['status']])) $counts[$row['status']]++;
}
$status = is_string($_GET['status'] ?? null) && isset($counts[$_GET['status']]) ? $_GET['status'] : '';
$filtered = $status === '' ? $rows : array_values(array_filter($rows, static fn($r) => $r['status'] === $status));
$pageTitle = 'My Feedback';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_navigation.php';
?>
<div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
    <div>
        <div class="small text-uppercase fw-semibold text-primary mb-2">Student portal</div>
        <h1 class="h3 fw-bold mb-1">My Feedback</h1>
        <p class="text-body-secondary mb-0">Track your submitted course evaluations and review progress.</p>
    </div>
    <a class="btn btn-primary" href="catalog.php">Browse courses <span aria-hidden="true">&rarr;</span></a>
</div>
<div class="row g-3 mb-4">
    <?php foreach ([['All submissions', count($rows), 'primary'], ['Pending review', $counts['submitted'], 'warning'], ['Reviewed', $counts['reviewed'], 'info'], ['Resolved', $counts['resolved'], 'success']] as [$label, $count, $tone]): ?>
    <div class="col-6 col-lg-3">
        <div class="card h-100 shadow-sm"><div class="card-body p-3">
            <div class="small text-body-secondary fw-semibold mb-2"><?= student_escape($label) ?></div>
            <div class="h3 fw-bold mb-0 portal-number"><?= (int) $count ?></div>
            <div class="portal-accent-line bg-<?= $tone ?> mt-3" aria-hidden="true"></div>
        </div></div>
    </div>
    <?php endforeach; ?>
</div>
<section class="card shadow-sm">
    <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
            <div><h2 class="h5 fw-semibold mb-1">Submission history</h2>
                <p class="small text-body-secondary mb-0"><?= count($filtered) ?> of <?= count($rows) ?> submissions &middot; Latest first</p></div>
            <form method="get" class="d-flex flex-wrap align-items-end gap-2">
                <div><label for="status" class="form-label small mb-1">Filter by status</label>
                    <select class="form-select" name="status" id="status">
                        <option value="">All statuses</option>
                        <?php foreach ($counts as $key => $count): ?>
                            <option value="<?= student_escape($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= student_escape(ucfirst($key)) ?> (<?= (int) $count ?>)</option>
                        <?php endforeach; ?>
                    </select></div>
                <button type="submit" class="btn btn-outline-primary">Filter</button>
                <?php if ($status !== ''): ?><a href="my_feedback.php" class="btn btn-outline-secondary">Reset</a><?php endif; ?>
            </form>
        </div>
        <?php if (!$filtered): ?>
            <div class="text-center py-5 bg-body-tertiary rounded-3">
                <p class="fw-semibold mb-1"><?= $rows ? 'No submissions match this status' : 'No feedback submitted yet' ?></p>
                <p class="small text-body-secondary"><?= $rows ? 'Choose another status or clear the filter.' : 'Your course evaluations will appear here after submission.' ?></p>
                <a class="btn btn-outline-primary" href="<?= $rows ? 'my_feedback.php' : 'catalog.php' ?>"><?= $rows ? 'Clear filter' : 'Explore courses' ?></a>
            </div>
        <?php else: ?>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Course</th><th scope="col">Instructor</th><th scope="col">Submitted (database time)</th><th scope="col">Your rating</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($filtered as $row): ?>
            <tr>
                <td><div class="fw-semibold"><?= student_escape($row['course_name']) ?></div><span class="small text-body-secondary"><?= student_escape($row['course_code']) ?></span></td>
                <td><?= student_escape($row['teacher_name']) ?></td>
                <td class="text-nowrap"><?= student_escape(student_display_date($row['submitted_at'])) ?></td>
                <td class="text-nowrap portal-number"><?php if ($row['average_rating'] !== null): ?><span class="portal-rating-star" aria-hidden="true">★</span> <strong><?= number_format((float) $row['average_rating'], 2) ?></strong><span class="small text-body-secondary">/5</span><?php else: ?>&mdash;<?php endif; ?></td>
                <td><span class="portal-status portal-status-<?= student_status_class($row['status']) ?>"><?= student_escape(ucfirst($row['status'])) ?></span></td>
                <td><div class="d-flex flex-wrap gap-2"><a class="btn btn-sm btn-outline-primary text-nowrap" href="feedback_detail.php?id=<?= (int) $row['feedback_id'] ?>">View details</a><a class="btn btn-sm btn-outline-secondary text-nowrap" href="download_feedback.php?id=<?= (int) $row['feedback_id'] ?>">TXT receipt</a></div></td>
            </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
