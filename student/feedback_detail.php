<?php
require_once __DIR__ . '/_helpers.php';
$row = student_feedback_detail($pdo, (int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT));
$pageTitle = 'Feedback Details';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_navigation.php';
?>
<div class="mx-auto" style="max-width: 820px">
<a href="my_feedback.php" class="btn btn-sm btn-outline-secondary mb-3">Back to My Feedback</a>
<div class="d-flex justify-content-between flex-wrap gap-2 mb-3"><h3 class="fw-bold">Feedback Details</h3><a class="btn btn-outline-primary" href="download_feedback.php?id=<?= (int) $row['feedback_id'] ?>">Download Receipt</a></div>
<div class="card shadow-sm mb-3"><div class="card-body">
<h5><?= student_escape($row['course_name']) ?> (<?= student_escape($row['course_code']) ?>)</h5>
<p class="mb-1">Instructor: <?= student_escape($row['teacher_name']) ?></p><p class="text-body-secondary">Submitted: <?= student_escape($row['submitted_at']) ?></p>
<div class="d-flex gap-2 flex-wrap" aria-label="Feedback workflow">
<?php $stages = ['submitted','reviewed','resolved']; $stage = array_search($row['status'], $stages, true); foreach ($stages as $i => $s): ?>
<span class="badge text-bg-<?= $i <= $stage ? 'success' : 'secondary' ?>"><?= student_escape(ucfirst($s)) ?><?= $i === $stage ? ' (current)' : '' ?></span>
<?php endforeach; ?></div></div></div>
<div class="card shadow-sm"><div class="card-body">
<h5>Evaluation responses</h5>
<?php foreach ($row['answers'] as $answer): ?>
<div class="border-bottom py-3"><div class="fw-semibold"><?= student_escape($answer['question']) ?></div>
<span class="text-warning" aria-hidden="true"><?= str_repeat('★', (int) $answer['rating']) . str_repeat('☆', 5 - (int) $answer['rating']) ?></span> <span><?= (int) $answer['rating'] ?>/5</span>
<?php if (trim((string) $answer['answer_text']) !== ''): ?><div class="mt-2"><div class="small fw-semibold">Comments</div><div><?= nl2br(student_escape($answer['answer_text'])) ?></div></div><?php endif; ?></div>
<?php endforeach; ?></div></div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
