<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

$user = requireApiLogin();
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'list';

    if ($action === 'take') {
        $quizId = (int) ($_GET['quiz_id'] ?? 0);
        $stmt = $pdo->prepare('
            SELECT q.*, c.course_code, c.title AS course_title
            FROM quizzes q
            JOIN courses c ON c.id = q.course_id
            WHERE q.id = ?
        ');
        $stmt->execute([$quizId]);
        $quiz = $stmt->fetch();
        if (!$quiz) {
            jsonResponse(['success' => false, 'message' => 'Quiz not found.'], 404);
        }

        $attempt = null;
        if ($user['role'] === 'student') {
            $attStmt = $pdo->prepare('SELECT * FROM quiz_attempts WHERE quiz_id = ? AND student_id = ?');
            $attStmt->execute([$quizId, $user['id']]);
            $attempt = $attStmt->fetch();
        }

        $fields = ($user['role'] === 'teacher' || $attempt)
            ? 'id, question_text, option_a, option_b, option_c, option_d, correct_option, points'
            : 'id, question_text, option_a, option_b, option_c, option_d, points';

        $qStmt = $pdo->prepare("SELECT $fields FROM quiz_questions WHERE quiz_id = ? ORDER BY id ASC");
        $qStmt->execute([$quizId]);

        jsonResponse([
            'success'   => true,
            'quiz'      => $quiz,
            'questions' => $qStmt->fetchAll(),
            'attempt'   => $attempt ?: null,
        ]);
    }

    if ($action === 'attempts') {
        if ($user['role'] !== 'teacher') {
            jsonResponse(['success' => false, 'message' => 'Only teachers can view all quiz attempts.'], 403);
        }
        $quizId = (int) ($_GET['quiz_id'] ?? 0);
        $stmt = $pdo->prepare('
            SELECT qa.*, u.full_name AS student_name, u.email AS student_email
            FROM quiz_attempts qa
            JOIN users u ON u.id = qa.student_id
            JOIN quizzes q ON q.id = qa.quiz_id
            WHERE qa.quiz_id = ? AND q.teacher_id = ?
            ORDER BY qa.attempted_at DESC
        ');
        $stmt->execute([$quizId, $user['id']]);
        jsonResponse(['success' => true, 'attempts' => $stmt->fetchAll()]);
    }

    if ($user['role'] === 'teacher') {
        $stmt = $pdo->prepare('
            SELECT q.*, c.course_code, c.title AS course_title,
                   (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count,
                   (SELECT COALESCE(SUM(points), 0) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS total_points,
                   (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id = q.id) AS attempt_count
            FROM quizzes q
            JOIN courses c ON c.id = q.course_id
            WHERE q.teacher_id = ?
            ORDER BY q.created_at DESC
        ');
        $stmt->execute([$user['id']]);
        jsonResponse(['success' => true, 'quizzes' => $stmt->fetchAll()]);
    } else {
        $stmt = $pdo->prepare('
            SELECT q.*, c.course_code, c.title AS course_title,
                   (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count,
                   (SELECT COALESCE(SUM(points), 0) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS total_points,
                   qa.score AS attempt_score, qa.total_points AS attempt_total, qa.attempted_at
            FROM quizzes q
            JOIN courses c ON c.id = q.course_id
            JOIN enrollments e ON e.course_id = c.id AND e.student_id = ?
            LEFT JOIN quiz_attempts qa ON qa.quiz_id = q.id AND qa.student_id = ?
            ORDER BY q.created_at DESC
        ');
        $stmt->execute([$user['id'], $user['id']]);
        jsonResponse(['success' => true, 'quizzes' => $stmt->fetchAll()]);
    }
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $action = $input['action'] ?? '';

    if ($action === 'create') {
        if ($user['role'] !== 'teacher') {
            jsonResponse(['success' => false, 'message' => 'Only teachers can create quizzes.'], 403);
        }
        $courseId    = (int) ($input['course_id'] ?? 0);
        $title       = trim((string) ($input['title'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $timeLimit   = max(1, (int) ($input['time_limit_minutes'] ?? 15));
        $questions   = $input['questions'] ?? [];

        if ($courseId <= 0 || $title === '' || !is_array($questions) || count($questions) === 0) {
            jsonResponse(['success' => false, 'message' => 'Course, title, and at least one question are required.'], 400);
        }

        $own = $pdo->prepare('SELECT id FROM courses WHERE id = ? AND teacher_id = ?');
        $own->execute([$courseId, $user['id']]);
        if (!$own->fetch()) {
            jsonResponse(['success' => false, 'message' => 'You do not own this course.'], 403);
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO quizzes (course_id, teacher_id, title, description, time_limit_minutes) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$courseId, $user['id'], $title, $description, $timeLimit]);
            $quizId = (int) $pdo->lastInsertId();

            $qStmt = $pdo->prepare('
                INSERT INTO quiz_questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, points)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ');

            foreach ($questions as $q) {
                $qText = trim((string) ($q['question_text'] ?? ''));
                $optA  = trim((string) ($q['option_a'] ?? ''));
                $optB  = trim((string) ($q['option_b'] ?? ''));
                $optC  = trim((string) ($q['option_c'] ?? ''));
                $optD  = trim((string) ($q['option_d'] ?? ''));
                $corr  = strtoupper(trim((string) ($q['correct_option'] ?? 'A')));
                $pts   = max(1, (int) ($q['points'] ?? 1));

                if ($qText === '' || $optA === '' || $optB === '' || $optC === '' || $optD === '' || !in_array($corr, ['A', 'B', 'C', 'D'], true)) {
                    throw new RuntimeException('Every question must have text, 4 options, and a valid correct option.');
                }
                $qStmt->execute([$quizId, $qText, $optA, $optB, $optC, $optD, $corr, $pts]);
            }

            $pdo->commit();
            jsonResponse(['success' => true, 'message' => 'Quiz created with ' . count($questions) . ' question(s).']);
        } catch (Throwable $e) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    if ($action === 'submit') {
        if ($user['role'] !== 'student') {
            jsonResponse(['success' => false, 'message' => 'Only students can submit quizzes.'], 403);
        }
        $quizId  = (int) ($input['quiz_id'] ?? 0);
        $answers = $input['answers'] ?? [];

        if ($quizId <= 0 || !is_array($answers)) {
            jsonResponse(['success' => false, 'message' => 'Invalid quiz submission.'], 400);
        }

        // Prevent duplicate attempt
        $dup = $pdo->prepare('SELECT id FROM quiz_attempts WHERE quiz_id = ? AND student_id = ?');
        $dup->execute([$quizId, $user['id']]);
        if ($dup->fetch()) {
            jsonResponse(['success' => false, 'message' => 'You have already completed this quiz.'], 409);
        }

        $qStmt = $pdo->prepare('SELECT id, correct_option, points FROM quiz_questions WHERE quiz_id = ?');
        $qStmt->execute([$quizId]);
        $questions = $qStmt->fetchAll();

        if (!$questions) {
            jsonResponse(['success' => false, 'message' => 'Quiz has no questions.'], 404);
        }

        $score = 0;
        $totalPoints = 0;
        $cleanAnswers = [];

        foreach ($questions as $q) {
            $qid = (string) $q['id'];
            $pts = (int) $q['points'];
            $totalPoints += $pts;
            $chosen = strtoupper(trim((string) ($answers[$qid] ?? '')));
            $cleanAnswers[$qid] = $chosen;
            if ($chosen === $q['correct_option']) {
                $score += $pts;
            }
        }

        $ins = $pdo->prepare('INSERT INTO quiz_attempts (quiz_id, student_id, score, total_points, answers_json) VALUES (?, ?, ?, ?, ?)');
        $ins->execute([$quizId, $user['id'], $score, $totalPoints, json_encode($cleanAnswers)]);

        jsonResponse([
            'success'      => true,
            'message'      => "Quiz submitted! You scored $score / $totalPoints.",
            'score'        => $score,
            'total_points' => $totalPoints,
        ]);
    }

    if ($action === 'delete') {
        if ($user['role'] !== 'teacher') {
            jsonResponse(['success' => false, 'message' => 'Only teachers can delete quizzes.'], 403);
        }
        $quizId = (int) ($input['quiz_id'] ?? 0);
        $pdo->prepare('DELETE FROM quizzes WHERE id = ? AND teacher_id = ?')->execute([$quizId, $user['id']]);
        jsonResponse(['success' => true, 'message' => 'Quiz deleted.']);
    }
}

jsonResponse(['success' => false, 'message' => 'Invalid request.'], 400);
