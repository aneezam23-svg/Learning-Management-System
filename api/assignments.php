<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

$user = requireApiLogin();
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'list';

    if ($action === 'submissions') {
        if ($user['role'] !== 'teacher') {
            jsonResponse(['success' => false, 'message' => 'Only teachers can view all submissions.'], 403);
        }
        $assignmentId = (int) ($_GET['assignment_id'] ?? 0);
        $stmt = $pdo->prepare('
            SELECT s.*, u.full_name AS student_name, u.email AS student_email, a.max_marks, a.title AS assignment_title
            FROM submissions s
            JOIN users u ON u.id = s.student_id
            JOIN assignments a ON a.id = s.assignment_id
            WHERE s.assignment_id = ? AND a.teacher_id = ?
            ORDER BY s.submitted_at DESC
        ');
        $stmt->execute([$assignmentId, $user['id']]);
        jsonResponse(['success' => true, 'submissions' => $stmt->fetchAll()]);
    }

    if ($user['role'] === 'teacher') {
        $stmt = $pdo->prepare('
            SELECT a.*, c.course_code, c.title AS course_title,
                   (SELECT COUNT(*) FROM submissions s WHERE s.assignment_id = a.id) AS submission_count,
                   (SELECT COUNT(*) FROM submissions s WHERE s.assignment_id = a.id AND s.status = "graded") AS graded_count
            FROM assignments a
            JOIN courses c ON c.id = a.course_id
            WHERE a.teacher_id = ?
            ORDER BY a.due_date ASC
        ');
        $stmt->execute([$user['id']]);
        jsonResponse(['success' => true, 'assignments' => $stmt->fetchAll()]);
    } else {
        $stmt = $pdo->prepare('
            SELECT a.*, c.course_code, c.title AS course_title,
                   s.id AS submission_id, s.status AS submission_status, s.marks_obtained, s.feedback, s.submitted_at, s.file_path AS submission_file
            FROM assignments a
            JOIN courses c ON c.id = a.course_id
            JOIN enrollments e ON e.course_id = c.id AND e.student_id = ?
            LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = ?
            ORDER BY a.due_date ASC
        ');
        $stmt->execute([$user['id'], $user['id']]);
        jsonResponse(['success' => true, 'assignments' => $stmt->fetchAll()]);
    }
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }
    $action = $input['action'] ?? ($_POST['action'] ?? '');

    if ($action === 'create') {
        if ($user['role'] !== 'teacher') {
            jsonResponse(['success' => false, 'message' => 'Only teachers can create assignments.'], 403);
        }
        $courseId    = (int) ($input['course_id'] ?? 0);
        $title       = trim((string) ($input['title'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $dueDate     = trim((string) ($input['due_date'] ?? ''));
        $maxMarks    = max(1, (int) ($input['max_marks'] ?? 100));

        if ($courseId <= 0 || $title === '' || $dueDate === '') {
            jsonResponse(['success' => false, 'message' => 'Course, title, and due date are required.'], 400);
        }

        $own = $pdo->prepare('SELECT id FROM courses WHERE id = ? AND teacher_id = ?');
        $own->execute([$courseId, $user['id']]);
        if (!$own->fetch()) {
            jsonResponse(['success' => false, 'message' => 'You do not own this course.'], 403);
        }

        $formattedDue = date('Y-m-d H:i:s', strtotime($dueDate));
        $stmt = $pdo->prepare('INSERT INTO assignments (course_id, teacher_id, title, description, due_date, max_marks) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$courseId, $user['id'], $title, $description, $formattedDue, $maxMarks]);
        jsonResponse(['success' => true, 'message' => 'Assignment created successfully.']);
    }

    if ($action === 'submit') {
        if ($user['role'] !== 'student') {
            jsonResponse(['success' => false, 'message' => 'Only students can submit assignments.'], 403);
        }
        $assignmentId   = (int) ($_POST['assignment_id'] ?? 0);
        $submissionText = trim((string) ($_POST['submission_text'] ?? ''));

        if ($assignmentId <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid assignment ID.'], 400);
        }

        // Verify student is enrolled in the assignment's course
        $check = $pdo->prepare('
            SELECT a.id FROM assignments a
            JOIN enrollments e ON e.course_id = a.course_id
            WHERE a.id = ? AND e.student_id = ?
        ');
        $check->execute([$assignmentId, $user['id']]);
        if (!$check->fetch()) {
            jsonResponse(['success' => false, 'message' => 'You must be enrolled in this course to submit.'], 403);
        }

        $filePath = null;
        if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/submissions/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $safeName = sanitizeFilename($_FILES['submission_file']['name']);
            if (!move_uploaded_file($_FILES['submission_file']['tmp_name'], $uploadDir . $safeName)) {
                jsonResponse(['success' => false, 'message' => 'Failed to save uploaded file.'], 500);
            }
            $filePath = 'uploads/submissions/' . $safeName;
        }

        if ($submissionText === '' && $filePath === null) {
            jsonResponse(['success' => false, 'message' => 'Please enter a response or attach a file.'], 400);
        }

        $stmt = $pdo->prepare('
            INSERT INTO submissions (assignment_id, student_id, submission_text, file_path, status, submitted_at)
            VALUES (?, ?, ?, ?, "submitted", NOW())
            ON DUPLICATE KEY UPDATE
                submission_text = VALUES(submission_text),
                file_path = COALESCE(VALUES(file_path), file_path),
                status = "submitted",
                submitted_at = NOW()
        ');
        $stmt->execute([$assignmentId, $user['id'], $submissionText, $filePath]);
        jsonResponse(['success' => true, 'message' => 'Assignment submitted successfully!']);
    }

    if ($action === 'grade') {
        if ($user['role'] !== 'teacher') {
            jsonResponse(['success' => false, 'message' => 'Only teachers can grade submissions.'], 403);
        }
        $submissionId = (int) ($input['submission_id'] ?? 0);
        $marks        = (float) ($input['marks_obtained'] ?? 0);
        $feedback     = trim((string) ($input['feedback'] ?? ''));

        $check = $pdo->prepare('
            SELECT s.id, a.max_marks
            FROM submissions s
            JOIN assignments a ON a.id = s.assignment_id
            WHERE s.id = ? AND a.teacher_id = ?
        ');
        $check->execute([$submissionId, $user['id']]);
        $row = $check->fetch();
        if (!$row) {
            jsonResponse(['success' => false, 'message' => 'Submission not found.'], 404);
        }
        if ($marks < 0 || $marks > (float) $row['max_marks']) {
            jsonResponse(['success' => false, 'message' => 'Marks must be between 0 and ' . $row['max_marks'] . '.'], 400);
        }

        $stmt = $pdo->prepare('UPDATE submissions SET marks_obtained = ?, feedback = ?, status = "graded", graded_at = NOW() WHERE id = ?');
        $stmt->execute([$marks, $feedback, $submissionId]);
        jsonResponse(['success' => true, 'message' => 'Submission graded successfully.']);
    }

    if ($action === 'delete') {
        if ($user['role'] !== 'teacher') {
            jsonResponse(['success' => false, 'message' => 'Only teachers can delete assignments.'], 403);
        }
        $assignmentId = (int) ($input['assignment_id'] ?? 0);
        $pdo->prepare('DELETE FROM assignments WHERE id = ? AND teacher_id = ?')->execute([$assignmentId, $user['id']]);
        jsonResponse(['success' => true, 'message' => 'Assignment deleted.']);
    }
}

jsonResponse(['success' => false, 'message' => 'Invalid request.'], 400);
