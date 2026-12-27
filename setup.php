<?php
/**
 * One-click Database & Demo Data Setup Script
 * Works on both local XAMPP (lms_db) and Railway MySQL (MYSQLDATABASE).
 */

require_once __DIR__ . '/config/db.php';

$messages = [];
$hasError = false;

try {
    $isCloud = (bool) getenv('MYSQLHOST');

    if ($isCloud) {
        // On Railway, the target database (e.g. `railway`) already exists
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET),
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    } else {
        // Locally on XAMPP, connect without dbname first so we can create lms_db
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, DB_PORT, DB_CHARSET),
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    $sql = file_get_contents(__DIR__ . '/database.sql');
    if ($sql === false) {
        throw new RuntimeException('Could not read database.sql');
    }

    if ($isCloud) {
        // Strip CREATE DATABASE / USE lms_db lines when running on managed cloud MySQL
        $sql = preg_replace('/CREATE\s+DATABASE\s+IF\s+NOT\s+EXISTS\s+`?lms_db`?[^;]*;/i', '', $sql);
        $sql = preg_replace('/USE\s+`?lms_db`?\s*;/i', '', $sql);
    }

    $pdo->exec($sql);
    $messages[] = 'Database schema (`' . DB_NAME . '` and all 9 tables) created or verified.';

    // Seed demo accounts & sample data only if users table is empty
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount === 0) {
        $teacherHash = password_hash('teacher123', PASSWORD_DEFAULT);
        $studentHash = password_hash('student123', PASSWORD_DEFAULT);

        $stmtUser = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $stmtUser->execute(['Dr. Sarah Jenkins', 'teacher@lms.edu', $teacherHash, 'teacher']);
        $teacherId = (int) $pdo->lastInsertId();

        $stmtUser->execute(['Alex Rivera', 'student@lms.edu', $studentHash, 'student']);
        $studentId = (int) $pdo->lastInsertId();

        // Sample courses
        $stmtCourse = $pdo->prepare('INSERT INTO courses (teacher_id, course_code, title, category, description) VALUES (?, ?, ?, ?, ?)');
        $stmtCourse->execute([
            $teacherId,
            'CS101',
            'Web Development Fundamentals',
            'Computer Science',
            'Learn HTML5, CSS3, modern JavaScript, PHP, and MySQL database integration from scratch.'
        ]);
        $course1Id = (int) $pdo->lastInsertId();

        $stmtCourse->execute([
            $teacherId,
            'DB202',
            'Relational Database Design',
            'Data & Systems',
            'Master ER modeling, SQL normalization, indexing, and query optimization with MySQL.'
        ]);
        $course2Id = (int) $pdo->lastInsertId();

        // Enroll demo student in CS101
        $pdo->prepare('INSERT INTO enrollments (course_id, student_id) VALUES (?, ?)')->execute([$course1Id, $studentId]);

        // Sample study material
        $pdo->prepare('INSERT INTO materials (course_id, teacher_id, title, description, external_url) VALUES (?, ?, ?, ?, ?)')
            ->execute([
                $course1Id,
                $teacherId,
                'HTML & CSS Quick Reference',
                'Official MDN documentation covering semantic HTML elements and CSS Flexbox/Grid.',
                'https://developer.mozilla.org/en-US/docs/Web'
            ]);

        // Sample assignment
        $dueDate = date('Y-m-d H:i:s', strtotime('+7 days'));
        $pdo->prepare('INSERT INTO assignments (course_id, teacher_id, title, description, due_date, max_marks) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([
                $course1Id,
                $teacherId,
                'Build a Responsive Portfolio Page',
                'Create a semantic HTML5 and CSS3 portfolio layout with a navigation bar, hero section, and contact form.',
                $dueDate,
                100
            ]);

        // Sample quiz + 3 questions
        $pdo->prepare('INSERT INTO quizzes (course_id, teacher_id, title, description, time_limit_minutes) VALUES (?, ?, ?, ?, ?)')
            ->execute([
                $course1Id,
                $teacherId,
                'Web Basics Checkpoint Quiz',
                'Quick 3-question check on HTML, JavaScript, and PHP.',
                10
            ]);
        $quizId = (int) $pdo->lastInsertId();

        $stmtQ = $pdo->prepare('INSERT INTO quiz_questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, points) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmtQ->execute([$quizId, 'Which HTML tag is used to link an external JavaScript file?', '<link>', '<script>', '<style>', '<js>', 'B', 5]);
        $stmtQ->execute([$quizId, 'Which PHP superglobal holds data sent via an HTTP POST form?', '$_GET', '$_SESSION', '$_POST', '$_COOKIE', 'C', 5]);
        $stmtQ->execute([$quizId, 'Which SQL statement is used to retrieve data from a MySQL table?', 'FETCH', 'GET', 'SELECT', 'READ', 'C', 5]);

        $messages[] = 'Demo data seeded: Teacher (teacher@lms.edu / teacher123), Student (student@lms.edu / student123), 2 courses, 1 material, 1 assignment, and 1 quiz.';
    } else {
        $messages[] = 'Existing users found — skipped demo data seeding.';
    }
} catch (Throwable $e) {
    $hasError = true;
    $messages[] = 'Setup failed: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LMS Setup</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
    <div class="auth-card" style="max-width: 560px;">
        <div class="brand-header">
            <div class="brand-logo">LMS</div>
            <h1>Database Setup</h1>
            <p class="muted">Learning Management System Initialization</p>
        </div>
        <div class="setup-log">
            <?php foreach ($messages as $msg): ?>
                <div class="alert <?= $hasError ? 'alert-error' : 'alert-success' ?>">
                    <?= htmlspecialchars($msg) ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (!$hasError): ?>
            <div style="margin-top: 20px; text-align: center;">
                <a href="index.php" class="btn btn-primary">Go to Login Page</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
