<?php
require_once __DIR__ . '/_helpers.php';

$assignmentId = filter_input(INPUT_GET, 'assignment_id', FILTER_VALIDATE_INT);
if (!$assignmentId || $assignmentId < 1) {
    http_response_code(404);
    exit('Course assignment not found.');
}
function eligible_assignment(PDO $pdo, int $assignmentId, bool $lock = false): array|false {
    $stmt = $pdo->prepare("SELECT ca.assignment_id, c.course_code, c.course_name, t.name AS teacher_name
        FROM course_assignments ca JOIN courses c ON c.course_id = ca.course_id
        JOIN users t ON t.user_id = ca.teacher_id AND t.role = 'teacher' AND t.is_verified = 1
        JOIN users s ON s.user_id = ? AND s.role = 'student' AND s.is_verified = 1
        WHERE ca.assignment_id = ? AND TRIM(s.department) <> '' AND TRIM(s.semester) <> ''
        AND TRIM(s.section) <> '' AND LOWER(TRIM(s.department)) = LOWER(TRIM(c.department))
        AND LOWER(TRIM(s.semester)) = LOWER(TRIM(c.semester))
        AND LOWER(TRIM(s.section)) = LOWER(TRIM(c.section))" . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([student_id(), $assignmentId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
function already_submitted(PDO $pdo, int $assignmentId): bool {
    $stmt = $pdo->prepare('SELECT feedback_id FROM feedback WHERE student_id = ? AND assignment_id = ?');
    $stmt->execute([student_id(), $assignmentId]);
    return (bool) $stmt->fetchColumn();
}
$course = eligible_assignment($pdo, $assignmentId);
if (!$course) {
    http_response_code(403);
    exit('You are not eligible to review this course.');
}
if (already_submitted($pdo, $assignmentId)) {
    set_flash('info', 'You have already submitted feedback for this course.');
    student_redirect('my_feedback.php');
}
$questions = $pdo->query('SELECT question_id, question FROM questions ORDER BY question_id')->fetchAll(PDO::FETCH_ASSOC);
$ratings = is_array($_POST['ratings'] ?? null) ? $_POST['ratings'] : [];
$comments = is_string($_POST['comments'] ?? null) ? $_POST['comments'] : '';
// Normalize browser form line endings and trim the same whitespace as survey.js.
$comments = str_replace(["\r\n", "\r"], "\n", $comments);
$comments = preg_replace('/\A[\p{Z}\x{0000}\x{0009}-\x{000D}\x{FEFF}]+|[\p{Z}\x{0000}\x{0009}-\x{000D}\x{FEFF}]+\z/u', '', $comments) ?? $comments;
// Count Unicode code points, including newlines; false means invalid UTF-8.
$commentLength = preg_match_all('/./us', $comments);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!student_post_token_valid()) $errors[] = 'Invalid session token. Refresh and try again.';
    if (!$questions) $errors[] = 'No survey questions are configured.';
    if ($commentLength === false || $commentLength < 1 || $commentLength > 4000) $errors[] = 'Enter a comment of 1–4,000 characters using valid text.';
    foreach ($questions as $q) {
        $rating = $ratings[$q['question_id']] ?? null;
        if (!is_string($rating) || !in_array($rating, ['1','2','3','4','5'], true)) {
            $errors[] = 'Select a rating for every question.';
            break;
        }
    }
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if (!eligible_assignment($pdo, $assignmentId, true)) {
                throw new RuntimeException('Course eligibility changed.');
            }
            if (already_submitted($pdo, $assignmentId)) {
                $pdo->rollBack();
                set_flash('info', 'Feedback was already submitted.');
                student_redirect('my_feedback.php');
            }
            $current = $pdo->query('SELECT question_id, question FROM questions ORDER BY question_id FOR SHARE')->fetchAll(PDO::FETCH_ASSOC);
            if ($current !== $questions) throw new RuntimeException('Survey questions changed.');
            $stmt = $pdo->prepare('INSERT INTO feedback (student_id, assignment_id) VALUES (?, ?)');
            $stmt->execute([student_id(), $assignmentId]);
            $feedbackId = (int) $pdo->lastInsertId();
            $stmt = $pdo->prepare('INSERT INTO feedback_answers (feedback_id, question_id, rating, answer_text) VALUES (?, ?, ?, ?)');
            foreach ($questions as $index => $q) {
                // General remarks are stored once, using the existing answer_text column.
                $stmt->execute([$feedbackId, $q['question_id'], (int) $ratings[$q['question_id']], $index === 0 ? $comments : null]);
            }
            $pdo->commit();
            set_flash('success', 'Your feedback was submitted successfully.');
            student_redirect('my_feedback.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if (already_submitted($pdo, $assignmentId)) {
                set_flash('info', 'Feedback was already submitted.');
                student_redirect('my_feedback.php');
            }
            error_log('Student feedback submission failed: ' . $e->getMessage());
            $errors[] = 'Feedback could not be saved. Refresh and try again.';
        }
    }
}
$answeredCount = 0;
foreach ($questions as $question) {
    if (in_array($ratings[$question['question_id']] ?? null, ['1','2','3','4','5'], true)) $answeredCount++;
}
$questionCount = count($questions);
$ratingLabels = [1 => 'Very poor', 2 => 'Poor', 3 => 'Fair', 4 => 'Good', 5 => 'Excellent'];
$pageTitle = 'Give Feedback';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_navigation.php';
?>
<div class="mx-auto" style="max-width: 820px">
    <a href="<?= BASE_URL ?>student/catalog.php" class="btn btn-sm btn-outline-secondary mb-3">Back to Course Catalog</a>
    <div class="small text-uppercase fw-semibold text-primary mb-2">Student portal</div>
    <h1 class="h3 fw-bold">Give Feedback</h1>
    <p class="text-body-secondary">Share constructive feedback about your learning experience.</p>
    <div class="card shadow-sm mb-4"><div class="card-body">
        <div class="small text-body-secondary"><?= student_escape($course['course_code']) ?></div>
        <h5 class="fw-semibold mb-1"><?= student_escape($course['course_name']) ?></h5>
        <div>Instructor: <?= student_escape($course['teacher_name']) ?></div>
    </div></div>
    <?php foreach ($errors as $error): ?><div class="alert alert-danger" role="alert"><?= student_escape($error) ?></div><?php endforeach; ?>
    <?php if (!$questions): ?>
        <div class="alert alert-warning">Survey questions are not available yet. Please contact your administrator.</div>
    <?php else: ?>
    <form method="post" action="?assignment_id=<?= (int) $assignmentId ?>" class="card shadow-sm student-survey" id="student-survey">
        <div class="card-body p-3 p-md-4">
            <input type="hidden" name="csrf_token" value="<?= student_escape(csrf_token()) ?>">
            <h2 class="h5 fw-semibold">Course evaluation</h2>
            <p class="small text-body-secondary">Choose one rating per question. All ratings and general comments are required.</p>
            <div class="student-survey-progress mb-4 p-3 rounded-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <span class="fw-semibold small">Question progress</span>
                    <span id="survey-progress-label" class="small text-body-secondary" aria-live="polite"><?= $answeredCount ?> of <?= $questionCount ?> answered</span>
                </div>
                <div class="progress" id="survey-progress" role="progressbar" aria-label="Questions answered" aria-valuemin="0" aria-valuemax="<?= $questionCount ?>" aria-valuenow="<?= $answeredCount ?>">
                    <div class="progress-bar" style="width: <?= (int) round(100 * $answeredCount / $questionCount) ?>%"></div>
                </div>
            </div>
            <?php foreach ($questions as $index => $q): $qid = (int) $q['question_id']; ?>
                <fieldset class="student-rating-question border-bottom pb-4 mb-4">
                    <legend class="fs-6 fw-semibold"><?= $index + 1 ?>. <?= student_escape($q['question']) ?></legend>
                    <div class="student-rating-options">
                        <?php for ($rating = 1; $rating <= 5; $rating++): ?>
                            <input type="radio" class="btn-check" name="ratings[<?= $qid ?>]" id="r<?= $qid ?>-<?= $rating ?>" value="<?= $rating ?>" <?= ($ratings[$qid] ?? null) === (string) $rating ? 'checked' : '' ?> required>
                            <label class="btn student-rating-option" for="r<?= $qid ?>-<?= $rating ?>">
                                <span class="student-rating-value"><?= $rating ?> <span aria-hidden="true">★</span></span>
                                <span class="student-rating-label"><?= student_escape($ratingLabels[$rating]) ?></span>
                            </label>
                        <?php endfor; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>
            <label for="comments" class="form-label fw-semibold">General comments <span class="small text-body-secondary fw-normal">(required)</span></label>
            <textarea id="comments" name="comments" class="form-control" rows="5" required aria-describedby="comments-help comments-count" placeholder="What worked well? What could be improved?"><?= student_escape($comments) ?></textarea>
            <div class="d-flex flex-wrap justify-content-between gap-2 mt-2 mb-4 small text-body-secondary">
                <span id="comments-help">Be specific, respectful and constructive. Maximum 4,000 characters.</span>
                <span id="comments-count" class="text-nowrap"><?= $commentLength === false ? 0 : $commentLength ?> / 4000 characters</span>
            </div>
            <div class="student-survey-progress p-3 rounded-3 mb-3">
                <div class="fw-semibold small mb-1">Before you submit</div>
                <p class="small text-body-secondary mb-0">Review your answers carefully. Each course assignment can be reviewed only once.</p>
            </div>
            <button class="btn btn-primary px-4" type="submit">Submit Feedback</button>
        </div>
    </form>
    <?php $surveyVersion = hash_file('sha256', __DIR__ . '/survey.js'); ?>
    <script src="<?= BASE_URL ?>student/survey.js<?= $surveyVersion ? '?v=' . $surveyVersion : '' ?>" defer></script>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
