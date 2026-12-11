<?php
require_once __DIR__ . '/../includes/auth_check_student.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/csrf.php';

function student_escape($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function student_id(): int {
    return (int) $_SESSION['user_id'];
}
function student_post_token_valid(): bool {
    return isset($_SESSION['csrf_token'], $_POST['csrf_token'])
        && is_string($_POST['csrf_token']) && csrf_valid();
}
function student_redirect(string $page): never {
    header('Location: ' . BASE_URL . 'student/' . $page);
    exit;
}
function student_feedback_rows(PDO $pdo, int $id, bool $recent = false): array {
    $sql = 'SELECT f.feedback_id, f.status, f.submitted_at, c.course_code, c.course_name,
                   u.name AS teacher_name,
                   (SELECT AVG(a.rating) FROM feedback_answers a WHERE a.feedback_id = f.feedback_id) AS average_rating
            FROM feedback f JOIN course_assignments ca ON ca.assignment_id = f.assignment_id
            JOIN courses c ON c.course_id = ca.course_id
            JOIN users u ON u.user_id = ca.teacher_id
            WHERE f.student_id = ? ORDER BY f.submitted_at DESC, f.feedback_id DESC';
    $stmt = $pdo->prepare($sql . ($recent ? ' LIMIT 5' : ''));
    $stmt->execute([$id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
function student_feedback_detail(PDO $pdo, int $id): array {
    $stmt = $pdo->prepare('SELECT f.feedback_id, f.status, f.submitted_at, c.course_code,
        c.course_name, u.name AS teacher_name FROM feedback f
        JOIN course_assignments ca ON ca.assignment_id = f.assignment_id
        JOIN courses c ON c.course_id = ca.course_id JOIN users u ON u.user_id = ca.teacher_id
        WHERE f.feedback_id = ? AND f.student_id = ?');
    $stmt->execute([$id, student_id()]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        http_response_code(404);
        exit('Feedback not found.');
    }
    $stmt = $pdo->prepare('SELECT q.question, a.rating, a.answer_text FROM feedback_answers a
        JOIN questions q ON q.question_id = a.question_id WHERE a.feedback_id = ? ORDER BY q.question_id');
    $stmt->execute([$id]);
    $row['answers'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return $row;
}
function student_status_class(string $status): string {
    return match ($status) {
        'resolved' => 'success', 'reviewed' => 'info', 'submitted' => 'warning', default => 'secondary'
    };
}

function student_display_date(string $value): string {
    // Display database wall-clock time without an unverified timezone conversion.
    $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);
    return $date && $date->format('Y-m-d H:i:s') === $value ? $date->format('d M Y, H:i') : $value;
}
