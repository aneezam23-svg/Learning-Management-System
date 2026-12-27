<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

$user = requireApiLogin();
$pdo = getDB();

if ($user['role'] === 'student') {
    $aStmt = $pdo->prepare('
        SELECT a.title AS item_title, c.course_code, c.title AS course_title,
               a.max_marks, s.marks_obtained, s.feedback, s.status, s.submitted_at
        FROM submissions s
        JOIN assignments a ON a.id = s.assignment_id
        JOIN courses c ON c.id = a.course_id
        WHERE s.student_id = ?
        ORDER BY s.submitted_at DESC
    ');
    $aStmt->execute([$user['id']]);

    $qStmt = $pdo->prepare('
        SELECT q.title AS item_title, c.course_code, c.title AS course_title,
               qa.score, qa.total_points, qa.attempted_at
        FROM quiz_attempts qa
        JOIN quizzes q ON q.id = qa.quiz_id
        JOIN courses c ON c.id = q.course_id
        WHERE qa.student_id = ?
        ORDER BY qa.attempted_at DESC
    ');
    $qStmt->execute([$user['id']]);

    jsonResponse([
        'success'            => true,
        'assignment_results' => $aStmt->fetchAll(),
        'quiz_results'       => $qStmt->fetchAll(),
    ]);
} else {
    $aStmt = $pdo->prepare('
        SELECT s.id AS submission_id, u.full_name AS student_name, u.email AS student_email,
               a.title AS item_title, c.course_code, a.max_marks, s.marks_obtained, s.feedback, s.status, s.submitted_at
        FROM submissions s
        JOIN users u ON u.id = s.student_id
        JOIN assignments a ON a.id = s.assignment_id
        JOIN courses c ON c.id = a.course_id
        WHERE a.teacher_id = ?
        ORDER BY s.submitted_at DESC
    ');
    $aStmt->execute([$user['id']]);

    $qStmt = $pdo->prepare('
        SELECT u.full_name AS student_name, u.email AS student_email,
               q.title AS item_title, c.course_code, qa.score, qa.total_points, qa.attempted_at
        FROM quiz_attempts qa
        JOIN users u ON u.id = qa.student_id
        JOIN quizzes q ON q.id = qa.quiz_id
        JOIN courses c ON c.id = q.course_id
        WHERE q.teacher_id = ?
        ORDER BY qa.attempted_at DESC
    ');
    $qStmt->execute([$user['id']]);

    jsonResponse([
        'success'            => true,
        'assignment_results' => $aStmt->fetchAll(),
        'quiz_results'       => $qStmt->fetchAll(),
    ]);
}
