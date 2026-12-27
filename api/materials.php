<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

$user = requireApiLogin();
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $courseId = (int) ($_GET['course_id'] ?? 0);
    if ($courseId <= 0) {
        jsonResponse(['success' => false, 'message' => 'Course ID is required.'], 400);
    }

    $stmt = $pdo->prepare('
        SELECT m.*, u.full_name AS teacher_name
        FROM materials m
        JOIN users u ON u.id = m.teacher_id
        WHERE m.course_id = ?
        ORDER BY m.created_at DESC
    ');
    $stmt->execute([$courseId]);
    jsonResponse(['success' => true, 'materials' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    if ($user['role'] !== 'teacher') {
        jsonResponse(['success' => false, 'message' => 'Only teachers can manage study materials.'], 403);
    }

    $action = $_POST['action'] ?? '';
    if ($action === '') {
        $json = json_decode(file_get_contents('php://input'), true);
        if (is_array($json)) {
            $action = $json['action'] ?? '';
            $_POST = array_merge($_POST, $json);
        }
    }

    if ($action === 'delete') {
        $materialId = (int) ($_POST['material_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT file_path FROM materials WHERE id = ? AND teacher_id = ?');
        $stmt->execute([$materialId, $user['id']]);
        $row = $stmt->fetch();
        if (!$row) {
            jsonResponse(['success' => false, 'message' => 'Material not found.'], 404);
        }
        if (!empty($row['file_path'])) {
            $fullPath = __DIR__ . '/../' . $row['file_path'];
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
        $pdo->prepare('DELETE FROM materials WHERE id = ? AND teacher_id = ?')->execute([$materialId, $user['id']]);
        jsonResponse(['success' => true, 'message' => 'Material removed.']);
    }

    $courseId    = (int) ($_POST['course_id'] ?? 0);
    $title       = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $externalUrl = trim((string) ($_POST['external_url'] ?? ''));

    if ($courseId <= 0 || $title === '') {
        jsonResponse(['success' => false, 'message' => 'Course and material title are required.'], 400);
    }

    // Verify teacher owns course
    $own = $pdo->prepare('SELECT id FROM courses WHERE id = ? AND teacher_id = ?');
    $own->execute([$courseId, $user['id']]);
    if (!$own->fetch()) {
        jsonResponse(['success' => false, 'message' => 'You do not own this course.'], 403);
    }

    $filePath = null;
    if (isset($_FILES['material_file']) && $_FILES['material_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/materials/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $safeName = sanitizeFilename($_FILES['material_file']['name']);
        if (!move_uploaded_file($_FILES['material_file']['tmp_name'], $uploadDir . $safeName)) {
            jsonResponse(['success' => false, 'message' => 'Failed to save uploaded file.'], 500);
        }
        $filePath = 'uploads/materials/' . $safeName;
    }

    if ($filePath === null && $externalUrl === '') {
        jsonResponse(['success' => false, 'message' => 'Please upload a file or provide an external resource URL.'], 400);
    }

    $stmt = $pdo->prepare('INSERT INTO materials (course_id, teacher_id, title, description, file_path, external_url) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$courseId, $user['id'], $title, $description, $filePath, $externalUrl !== '' ? $externalUrl : null]);

    jsonResponse(['success' => true, 'message' => 'Study material uploaded successfully.']);
}

jsonResponse(['success' => false, 'message' => 'Invalid request.'], 400);
