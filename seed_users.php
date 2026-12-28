<?php
/**
 * Seed additional demo Teachers (5) and Students (15) and enroll students in courses.
 * Visit http://localhost/lms/seed_users.php once in your browser.
 */

require_once __DIR__ . '/config/db.php';

$pdo = getDB();
$messages = [];
$hasError = false;

try {
    $defaultHash = password_hash('password123', PASSWORD_DEFAULT);

    $teachers = [
        ['Prof. Michael Chen', 'm.chen@lms.edu'],
        ['Dr. Ayesha Khan', 'a.khan@lms.edu'],
        ['Prof. David Miller', 'd.miller@lms.edu'],
        ['Dr. Elena Rostova', 'e.rostova@lms.edu'],
        ['Prof. Omar Farooq', 'o.farooq@lms.edu'],
    ];

    $students = [
        ['Emma Watson', 'emma.w@lms.edu'],
        ['Liam Johnson', 'liam.j@lms.edu'],
        ['Sophia Patel', 'sophia.p@lms.edu'],
        ['Noah Williams', 'noah.w@lms.edu'],
        ['Olivia Brown', 'olivia.b@lms.edu'],
        ['Zainab Ali', 'zainab.a@lms.edu'],
        ['Ethan Davis', 'ethan.d@lms.edu'],
        ['Mia Martinez', 'mia.m@lms.edu'],
        ['Lucas Garcia', 'lucas.g@lms.edu'],
        ['Ava Rodriguez', 'ava.r@lms.edu'],
        ['Hamza Tariq', 'hamza.t@lms.edu'],
        ['Isabella Lee', 'isabella.l@lms.edu'],
        ['Mason Clark', 'mason.c@lms.edu'],
        ['Charlotte Lewis', 'charlotte.l@lms.edu'],
        ['Bilal Ahmed', 'bilal.a@lms.edu'],
    ];

    $stmtUser = $pdo->prepare('
        INSERT IGNORE INTO users (full_name, email, password_hash, role)
        VALUES (?, ?, ?, ?)
    ');

    $teachersAdded = 0;
    foreach ($teachers as $t) {
        $stmtUser->execute([$t[0], $t[1], $defaultHash, 'teacher']);
        if ($stmtUser->rowCount() > 0) {
            $teachersAdded++;
        }
    }

    $studentsAdded = 0;
    $studentIds = [];
    foreach ($students as $s) {
        $stmtUser->execute([$s[0], $s[1], $defaultHash, 'student']);
        if ($stmtUser->rowCount() > 0) {
            $studentsAdded++;
        }
        $idStmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $idStmt->execute([$s[1]]);
        $sid = (int) $idStmt->fetchColumn();
        if ($sid > 0) {
            $studentIds[] = $sid;
        }
    }

    $messages[] = "Added $teachersAdded new teacher(s) and $studentsAdded new student(s). (Default password for all: password123)";

    // Enroll each seeded student into up to 4 existing courses
    $courseIds = $pdo->query('SELECT id FROM courses ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
    if (!empty($courseIds) && !empty($studentIds)) {
        $stmtEnroll = $pdo->prepare('INSERT IGNORE INTO enrollments (course_id, student_id) VALUES (?, ?)');
        $enrollCount = 0;
        foreach ($studentIds as $idx => $sid) {
            $totalCourses = count($courseIds);
            $picks = min(4, $totalCourses);
            for ($k = 0; $k < $picks; $k++) {
                $cid = (int) $courseIds[($idx + $k) % $totalCourses];
                $stmtEnroll->execute([$cid, $sid]);
                if ($stmtEnroll->rowCount() > 0) {
                    $enrollCount++;
                }
            }
        }
        $messages[] = "Created $enrollCount course enrollment(s) for the new students.";
    }
} catch (Throwable $e) {
    $hasError = true;
    $messages[] = 'Error: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seed Users — LMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
    <div class="auth-card" style="max-width: 560px;">
        <div class="brand-header">
            <div class="brand-logo">LMS</div>
            <h1>Seed Teachers &amp; Students</h1>
            <p class="muted">Bulk User Generator</p>
        </div>
        <div>
            <?php foreach ($messages as $msg): ?>
                <div class="alert <?= $hasError ? 'alert-error' : 'alert-success' ?>">
                    <?= htmlspecialchars($msg) ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div style="margin-top: 20px; text-align: center;">
            <a href="dashboard.php" class="btn btn-primary">Go to Dashboard</a>
        </div>
    </div>
</body>
</html>
