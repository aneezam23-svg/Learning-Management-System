<?php
/**
 * Seed 20 sample courses for the teacher and enroll the demo student.
 * Visit http://localhost/lms/seed_courses.php once in your browser.
 */

require_once __DIR__ . '/config/db.php';

$pdo = getDB();
$messages = [];
$hasError = false;

try {
    // Find first teacher (prefers teacher@lms.edu)
    $teacherId = (int) $pdo->query("SELECT id FROM users WHERE role = 'teacher' ORDER BY (email = 'teacher@lms.edu') DESC, id ASC LIMIT 1")->fetchColumn();
    if ($teacherId <= 0) {
        throw new RuntimeException('No teacher account found. Run setup.php or register a teacher first.');
    }

    // Find first student (prefers student@lms.edu)
    $studentId = (int) $pdo->query("SELECT id FROM users WHERE role = 'student' ORDER BY (email = 'student@lms.edu') DESC, id ASC LIMIT 1")->fetchColumn();

    $courses = [
        ['CS102', 'Data Structures & Algorithms', 'Computer Science', 'Arrays, linked lists, trees, graphs, sorting, and algorithm complexity analysis.'],
        ['CS201', 'Object-Oriented Programming', 'Computer Science', 'Classes, inheritance, polymorphism, encapsulation, and design patterns.'],
        ['CS205', 'Computer Networks', 'Networking', 'TCP/IP, HTTP, DNS, routing protocols, and socket programming fundamentals.'],
        ['CS301', 'Operating Systems', 'Systems', 'Processes, threads, CPU scheduling, memory management, and file systems.'],
        ['CS305', 'Software Engineering', 'Software Engineering', 'SDLC, requirements engineering, UML modeling, testing, and version control.'],
        ['WD201', 'Full-Stack PHP & MySQL', 'Web Development', 'Build dynamic database-driven web applications with PHP PDO and MySQL.'],
        ['JS101', 'Modern JavaScript & DOM', 'Web Development', 'ES6+, async/await, Fetch API, event handling, and interactive web UIs.'],
        ['PY101', 'Python Programming', 'Programming', 'Core Python syntax, functions, file handling, modules, and automation.'],
        ['AI101', 'Introduction to Artificial Intelligence', 'AI & Data', 'Search algorithms, knowledge representation, reasoning, and AI ethics.'],
        ['ML201', 'Machine Learning Foundations', 'AI & Data', 'Supervised and unsupervised learning, regression, classification, and evaluation.'],
        ['DS101', 'Data Science with Python', 'AI & Data', 'Data cleaning, exploratory analysis, visualization, and statistical insights.'],
        ['CY101', 'Cybersecurity Essentials', 'Security', 'Threat modeling, cryptography basics, authentication, and network defense.'],
        ['SE202', 'Web Application Security', 'Security', 'Preventing SQL injection, XSS, CSRF, and securing session management.'],
        ['CL201', 'Cloud Computing & DevOps', 'Cloud', 'Containers, Docker, CI/CD pipelines, and cloud deployment architectures.'],
        ['MB101', 'Mobile App Development', 'Mobile', 'Responsive mobile interfaces, state management, and REST API integration.'],
        ['UI101', 'UI/UX Design Principles', 'Design', 'Wireframing, typography, color contrast, accessibility, and usability testing.'],
        ['UX202', 'Human-Computer Interaction', 'Design', 'User research, interaction models, prototyping, and heuristic evaluation.'],
        ['MA101', 'Discrete Mathematics', 'Mathematics', 'Logic, sets, relations, combinatorics, and graph theory for computing.'],
        ['ST101', 'Probability & Statistics', 'Mathematics', 'Distributions, hypothesis testing, correlation, and statistical inference.'],
        ['PM101', 'Agile Project Management', 'Management', 'Scrum, Kanban, sprint planning, backlog prioritization, and team collaboration.'],
    ];

    $stmtInsert = $pdo->prepare('
        INSERT IGNORE INTO courses (teacher_id, course_code, title, category, description)
        VALUES (?, ?, ?, ?, ?)
    ');

    $added = 0;
    $courseIds = [];
    foreach ($courses as $c) {
        $stmtInsert->execute([$teacherId, $c[0], $c[1], $c[2], $c[3]]);
        if ($stmtInsert->rowCount() > 0) {
            $added++;
        }
        $idStmt = $pdo->prepare('SELECT id FROM courses WHERE course_code = ?');
        $idStmt->execute([$c[0]]);
        $cid = (int) $idStmt->fetchColumn();
        if ($cid > 0) {
            $courseIds[] = $cid;
        }
    }

    $messages[] = "Processed 20 courses ($added newly added for teacher ID #$teacherId).";

    if ($studentId > 0 && !empty($courseIds)) {
        $stmtEnroll = $pdo->prepare('INSERT IGNORE INTO enrollments (course_id, student_id) VALUES (?, ?)');
        $enrolled = 0;
        // Enroll demo student in the first 10 courses (leaving 10 in catalog to enroll manually)
        foreach (array_slice($courseIds, 0, 10) as $cid) {
            $stmtEnroll->execute([$cid, $studentId]);
            if ($stmtEnroll->rowCount() > 0) {
                $enrolled++;
            }
        }
        $messages[] = "Enrolled demo student (#$studentId) in 10 of the new courses ($enrolled new enrollments). All 20 courses are visible to students in Courses & Materials.";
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
    <title>Seed 20 Courses — LMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
    <div class="auth-card" style="max-width: 560px;">
        <div class="brand-header">
            <div class="brand-logo">LMS</div>
            <h1>Seed 20 Courses</h1>
            <p class="muted">Bulk Course Generator</p>
        </div>
        <div>
            <?php foreach ($messages as $msg): ?>
                <div class="alert <?= $hasError ? 'alert-error' : 'alert-success' ?>">
                    <?= htmlspecialchars($msg) ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div style="margin-top: 20px; text-align: center;">
            <a href="courses.php" class="btn btn-primary">View All Courses</a>
        </div>
    </div>
</body>
</html>
