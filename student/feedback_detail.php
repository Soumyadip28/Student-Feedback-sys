<?php
require_once __DIR__ . '/_helpers.php';
$row = student_feedback_detail($pdo, (int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT));
$answers = $row['answers'];
$count = count($answers);
$average = $count ? array_sum(array_column($answers, 'rating')) / $count : null;
$stages = ['submitted' => 'Feedback received', 'reviewed' => 'Review recorded', 'resolved' => 'Review process complete'];
$stage = array_search($row['status'], array_keys($stages), true);
$labels = [1 => 'Very poor', 2 => 'Poor', 3 => 'Fair', 4 => 'Good', 5 => 'Excellent'];
$comments = trim((string) ($answers[0]['answer_text'] ?? ''));
$pageTitle = 'Feedback Details';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_navigation.php';
?>
<div class="mx-auto" style="max-width: 960px">
    <a href="my_feedback.php" class="btn btn-sm btn-outline-secondary mb-3">&larr; Back to My Feedback</a>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><div class="small text-uppercase fw-semibold text-primary mb-2">Student portal</div>
            <h1 class="h3 fw-bold mb-1">Feedback Details</h1><p class="text-body-secondary mb-0">Your submitted evaluation is read-only.</p></div>
        <div class="d-flex flex-wrap gap-2"><a class="btn btn-primary" href="receipt.php?id=<?= (int) $row['feedback_id'] ?>">PDF receipt</a><a class="btn btn-outline-secondary" href="download_feedback.php?id=<?= (int) $row['feedback_id'] ?>">TXT receipt</a></div>
    </div>
    <section class="card shadow-sm mb-4"><div class="card-body p-3 p-md-4">
        <div class="row g-3 align-items-center">
            <div class="col-md-8">
                <div class="small text-body-secondary mb-1">Reference #<?= (int) $row['feedback_id'] ?> &middot; <?= student_escape($row['course_code']) ?></div>
                <h2 class="h4 fw-bold mb-2"><?= student_escape($row['course_name']) ?></h2>
                <p class="mb-1">Instructor: <?= student_escape($row['teacher_name']) ?></p>
                <p class="small text-body-secondary mb-3">Submitted: <?= student_escape(student_display_date($row['submitted_at'])) ?> (database time)</p>
                <span class="portal-status portal-status-<?= student_status_class($row['status']) ?>"><?= student_escape(ucfirst($row['status'])) ?></span>
            </div>
            <div class="col-md-4"><div class="portal-score-panel rounded-3 p-3 text-center">
                <div class="small text-body-secondary fw-semibold">Your average rating</div>
                <div class="display-6 fw-bold portal-number my-1"><?= $average === null ? '&mdash;' : number_format($average, 2) ?><span class="fs-6 text-body-secondary"> / 5</span></div>
                <div class="small text-body-secondary"><?= $count ?> rated <?= $count === 1 ? 'question' : 'questions' ?></div>
            </div></div>
        </div>
    </div></section>
    <section class="card shadow-sm mb-4"><div class="card-body p-3 p-md-4">
        <h2 class="h5 fw-semibold mb-1">Review status</h2>
        <p class="small text-body-secondary mb-3">Current workflow stage, not a dated activity history.</p>
        <ol class="portal-workflow list-unstyled row g-2 mb-0" aria-label="Feedback workflow">
            <?php $i = 0; foreach ($stages as $key => $hint): $current = $stage !== false && $i === $stage; $past = $stage !== false && $i < $stage; ?>
            <li class="col-12 col-sm-4" <?= $current ? 'aria-current="step"' : '' ?>>
                <div class="portal-stage h-100 rounded-3 p-3 <?= $current ? 'portal-stage-current' : '' ?>">
                    <div class="d-flex align-items-center gap-2 mb-2"><span class="portal-step-number" aria-hidden="true"><?= $past ? '✓' : $i + 1 ?></span><strong><?= student_escape(ucfirst($key)) ?></strong></div>
                    <div class="small text-body-secondary"><?= $current ? 'Current stage' : ($past ? 'Completed stage' : 'Upcoming stage') ?></div>
                    <div class="small mt-1"><?= student_escape($hint) ?></div>
                </div>
            </li>
            <?php $i++; endforeach; ?>
        </ol>
    </div></section>
    <section class="card shadow-sm mb-4"><div class="card-body p-3 p-md-4">
        <h2 class="h5 fw-semibold mb-1">Evaluation responses</h2>
        <p class="small text-body-secondary mb-3">Individual scores from your submitted survey.</p>
        <?php if (!$answers): ?><p class="text-body-secondary mb-0">No answers available.</p><?php endif; ?>
        <?php foreach ($answers as $i => $answer): $rating = max(0, min(5, (int) $answer['rating'])); ?>
        <div class="portal-response py-3">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                <div class="fw-semibold"><?= $i + 1 ?>. <?= student_escape($answer['question']) ?></div>
                <div class="text-nowrap portal-number"><span class="portal-rating-star" aria-hidden="true"><?= str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) ?></span> <strong><?= $rating ?>/5</strong> <span class="small text-body-secondary"><?= student_escape($labels[$rating] ?? '') ?></span></div>
            </div>
            <div class="progress portal-answer-bar mt-2" role="progressbar" aria-label="Question <?= $i + 1 ?> rating" aria-valuemin="0" aria-valuemax="5" aria-valuenow="<?= $rating ?>"><div class="progress-bar" style="width:<?= $rating * 20 ?>%"></div></div>
            <?php if ($i > 0 && trim((string) $answer['answer_text']) !== ''): ?><div class="small mt-2 portal-comment"><?= nl2br(student_escape($answer['answer_text'])) ?></div><?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div></section>
    <section class="card shadow-sm"><div class="card-body p-3 p-md-4">
        <h2 class="h5 fw-semibold mb-2">General comments</h2>
        <p class="portal-comment mb-0"><?= $comments !== '' ? nl2br(student_escape($comments)) : 'No general comments recorded.' ?></p>
    </div></section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
