<?php
require_once __DIR__ . '/_helpers.php';
$row = student_feedback_detail($pdo, (int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'");
$answers = $row['answers'];
$count = count($answers);
$average = $count ? array_sum(array_column($answers, 'rating')) / $count : null;
$labels = [1 => 'Very poor', 2 => 'Poor', 3 => 'Fair', 4 => 'Good', 5 => 'Excellent'];
$comments = trim((string) ($answers[0]['answer_text'] ?? ''));
$id = (int) $row['feedback_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>FeedbackSys - Receipt <?= $id ?></title>
<link rel="stylesheet" href="receipt.css">
<script src="receipt.js" defer></script>
</head>
<body>
<nav class="toolbar" aria-label="Receipt actions">
    <a href="feedback_detail.php?id=<?= $id ?>">&larr; Back to details</a>
    <div class="actions"><a href="download_feedback.php?id=<?= $id ?>">Download TXT</a><button type="button" id="receipt-print">Print / Save as PDF</button></div>
    <p>In the print dialog choose Save as PDF (Mac: PDF menu). Disable browser headers and footers if enabled.</p>
    <noscript>Use your browser's Print command to save this receipt as PDF.</noscript>
</nav>
<main class="receipt">
    <header class="receipt-header"><div><div class="brand">Feedback<span>Sys</span></div><div class="muted">Student Feedback System</div></div><div class="private-label">PRIVATE STUDENT COPY</div></header>
    <section class="intro"><div class="eyebrow">COURSE EVALUATION</div><h1>Feedback receipt</h1><p class="muted">A record of your submitted course evaluation.</p></section>
    <section class="summary" aria-label="Submission summary">
        <div><div class="eyebrow">REFERENCE #<?= $id ?> &middot; <?= student_escape($row['course_code']) ?></div><h2><?= student_escape($row['course_name']) ?></h2>
        <dl><dt>Instructor</dt><dd><?= student_escape($row['teacher_name']) ?></dd><dt>Submitted</dt><dd><?= student_escape(student_display_date($row['submitted_at'])) ?> (database time)</dd><dt>Current status</dt><dd><span class="status <?= student_escape(student_status_class($row['status'])) ?>"><?= student_escape(ucfirst($row['status'])) ?></span></dd></dl></div>
        <div class="score"><div class="muted">Your average rating</div><div class="score-value"><?= $average === null ? '—' : number_format($average, 2) ?><small> / 5</small></div><div class="muted"><?= $count ?> rated <?= $count === 1 ? 'question' : 'questions' ?></div></div>
    </section>
    <section class="responses"><h2>Evaluation responses</h2><p class="muted">1 = Very poor &middot; 5 = Excellent</p>
        <?php if (!$answers): ?><p>No answers available.</p><?php endif; ?>
        <ol class="answers">
        <?php foreach ($answers as $i => $answer): $rating = (int) $answer['rating']; ?>
        <li><div class="answer-row"><span><?= $i + 1 ?>. <?= student_escape($answer['question']) ?></span><span class="rating"><strong><?= $rating ?>/5</strong> <?= student_escape($labels[$rating] ?? '') ?></span></div>
        <?php if ($i > 0 && trim((string) $answer['answer_text']) !== ''): ?><p class="comment-text"><?= student_escape($answer['answer_text']) ?></p><?php endif; ?></li>
        <?php endforeach; ?>
        </ol>
    </section>
    <section class="comments"><h2>General comments</h2><p class="comment-text"><?= $comments !== '' ? student_escape($comments) : 'No general comments recorded.' ?></p></section>
    <footer class="receipt-footer"><p><strong>For your personal records.</strong> This receipt confirms recorded submission, not completion of review. Status reflects the record when this receipt was opened.</p><p>FeedbackSys &middot; Student Feedback System</p></footer>
</main>
</body>
</html>
