<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

$user = requireApiLogin();
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if ($user['role'] === 'teacher') {
        $stmt = $pdo->prepare('
            SELECT c.*,
                   (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS student_count,
                   (SELECT COUNT(*) FROM materials m WHERE m.course_id = c.id) AS material_count
            FROM courses c
            WHERE c.teacher_id = ?
            ORDER BY c.created_at DESC
        ');
        $stmt->execute([$user['id']]);
        jsonResponse(['success' => true, 'courses' => $stmt->fetchAll()]);
    } else {
        $stmt = $pdo->prepare('
            SELECT c.*, u.full_name AS teacher_name,
                   EXISTS(SELECT 1 FROM enrollments e WHERE e.course_id = c.id AND e.student_id = ?) AS is_enrolled,
                   (SELECT COUNT(*) FROM materials m WHERE m.course_id = c.id) AS material_count
            FROM courses c
            JOIN users u ON u.id = c.teacher_id
            ORDER BY is_enrolled DESC, c.created_at DESC
        ');
        $stmt->execute([$user['id']]);
        jsonResponse(['success' => true, 'courses' => $stmt->fetchAll()]);
    }
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$action = $input['action'] ?? '';

if ($method === 'POST') {
    if ($action === 'create') {
        if ($user['role'] !== 'teacher') {
            jsonResponse(['success' => false, 'message' => 'Only teachers can create courses.'], 403);
        }
        $code        = strtoupper(trim((string) ($input['course_code'] ?? '')));
        $title       = trim((string) ($input['title'] ?? ''));
        $category    = trim((string) ($input['category'] ?? 'General')) ?: 'General';
        $description = trim((string) ($input['description'] ?? ''));

        if ($code === '' || $title === '') {
            jsonResponse(['success' => false, 'message' => 'Course code and title are required.'], 400);
        }

        $dup = $pdo->prepare('SELECT id FROM courses WHERE course_code = ?');
        $dup->execute([$code]);
        if ($dup->fetch()) {
            jsonResponse(['success' => false, 'message' => 'Course code already exists.'], 409);
        }

        $stmt = $pdo->prepare('INSERT INTO courses (teacher_id, course_code, title, category, description) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$user['id'], $code, $title, $category, $description]);

        jsonResponse(['success' => true, 'message' => 'Course created successfully.', 'course_id' => (int) $pdo->lastInsertId()]);
    }

    if ($action === 'enroll') {
        if ($user['role'] !== 'student') {
            jsonResponse(['success' => false, 'message' => 'Only students can enroll in courses.'], 403);
        }
        $courseId = (int) ($input['course_id'] ?? 0);
        if ($courseId <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid course ID.'], 400);
        }

        $stmt = $pdo->prepare('INSERT IGNORE INTO enrollments (course_id, student_id) VALUES (?, ?)');
        $stmt->execute([$courseId, $user['id']]);
        jsonResponse(['success' => true, 'message' => 'Enrolled in course!']);
    }

    if ($action === 'unenroll') {
        if ($user['role'] !== 'student') {
            jsonResponse(['success' => false, 'message' => 'Only students can unenroll.'], 403);
        }
        $courseId = (int) ($input['course_id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM enrollments WHERE course_id = ? AND student_id = ?');
        $stmt->execute([$courseId, $user['id']]);
        jsonResponse(['success' => true, 'message' => 'Unenrolled from course.']);
    }

    if ($action === 'delete') {
        if ($user['role'] !== 'teacher') {
            jsonResponse(['success' => false, 'message' => 'Only teachers can delete courses.'], 403);
        }
        $courseId = (int) ($input['course_id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM courses WHERE id = ? AND teacher_id = ?');
        $stmt->execute([$courseId, $user['id']]);
        jsonResponse(['success' => true, 'message' => 'Course deleted.']);
    }
}

jsonResponse(['success' => false, 'message' => 'Invalid request.'], 400);
