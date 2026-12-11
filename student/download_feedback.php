<?php
require_once __DIR__ . '/_helpers.php';
$row = student_feedback_detail($pdo, (int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT));
header('Content-Type: text/plain; charset=UTF-8');
header('Content-Disposition: attachment; filename="feedback-' . (int) $row['feedback_id'] . '.txt"');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
echo "STUDENT FEEDBACK SYSTEM\nFeedback receipt\n========================================\n";
echo "Reference: " . $row['feedback_id'] . "\nCourse: " . $row['course_name'] . " (" . $row['course_code'] . ")\n";
echo "Instructor: " . $row['teacher_name'] . "\nSubmitted: " . $row['submitted_at'] . "\nStatus: " . ucfirst($row['status']) . "\n\n";
foreach ($row['answers'] as $i => $answer) {
    echo ($i + 1) . ". " . $answer['question'] . "\nRating: " . $answer['rating'] . "/5\n";
    if (trim((string) $answer['answer_text']) !== '') echo "Comments: " . $answer['answer_text'] . "\n";
    echo "\n";
}
exit;
