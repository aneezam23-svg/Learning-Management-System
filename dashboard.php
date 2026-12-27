<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';
requireLogin();

$user = currentUser();
$pdo = getDB();
$pageTitle = 'Dashboard';

if ($user['role'] === 'teacher') {
    $courseCount = (int) $pdo->query("SELECT COUNT(*) FROM courses WHERE teacher_id = {$user['id']}")->fetchColumn();
    $studentCount = (int) $pdo->query("
        SELECT COUNT(DISTINCT e.student_id)
        FROM enrollments e
        JOIN courses c ON c.id = e.course_id
        WHERE c.teacher_id = {$user['id']}
    ")->fetchColumn();
    $pendingGrades = (int) $pdo->query("
        SELECT COUNT(*)
        FROM submissions s
        JOIN assignments a ON a.id = s.assignment_id
        WHERE a.teacher_id = {$user['id']} AND s.status = 'submitted'
    ")->fetchColumn();
    $quizCount = (int) $pdo->query("SELECT COUNT(*) FROM quizzes WHERE teacher_id = {$user['id']}")->fetchColumn();

    $recentCourses = $pdo->prepare('SELECT * FROM courses WHERE teacher_id = ? ORDER BY created_at DESC LIMIT 4');
    $recentCourses->execute([$user['id']]);
    $courses = $recentCourses->fetchAll();
} else {
    $courseCount = (int) $pdo->query("SELECT COUNT(*) FROM enrollments WHERE student_id = {$user['id']}")->fetchColumn();
    $pendingAssignments = (int) $pdo->query("
        SELECT COUNT(*)
        FROM assignments a
        JOIN enrollments e ON e.course_id = a.course_id AND e.student_id = {$user['id']}
        LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = {$user['id']}
        WHERE s.id IS NULL
    ")->fetchColumn();
    $completedQuizzes = (int) $pdo->query("SELECT COUNT(*) FROM quiz_attempts WHERE student_id = {$user['id']}")->fetchColumn();
    $gradedCount = (int) $pdo->query("SELECT COUNT(*) FROM submissions WHERE student_id = {$user['id']} AND status = 'graded'")->fetchColumn();

    $recentCourses = $pdo->prepare('
        SELECT c.*, u.full_name AS teacher_name
        FROM courses c
        JOIN enrollments e ON e.course_id = c.id AND e.student_id = ?
        JOIN users u ON u.id = c.teacher_id
        ORDER BY e.enrolled_at DESC LIMIT 4
    ');
    $recentCourses->execute([$user['id']]);
    $courses = $recentCourses->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="welcome-banner">
    <div>
        <h2>Welcome back, <?= htmlspecialchars($user['full_name']) ?>!</h2>
        <p class="muted">
            <?= $user['role'] === 'teacher'
                ? 'Manage your courses, upload study materials, create assessments, and grade student work.'
                : 'Access your enrolled courses, study materials, upcoming assignments, quizzes, and grades.' ?>
        </p>
    </div>
    <div class="banner-actions">
        <a href="courses.php" class="btn btn-primary"><?= $user['role'] === 'teacher' ? 'Manage Courses' : 'Browse Courses' ?></a>
        <a href="assignments.php" class="btn btn-outline">View Assignments</a>
    </div>
</section>

<section class="stats-grid">
    <?php if ($user['role'] === 'teacher'): ?>
        <div class="stat-card">
            <div class="stat-label">Courses Taught</div>
            <div class="stat-value"><?= $courseCount ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Enrolled Students</div>
            <div class="stat-value"><?= $studentCount ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Pending Grading</div>
            <div class="stat-value"><?= $pendingGrades ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Active Quizzes</div>
            <div class="stat-value"><?= $quizCount ?></div>
        </div>
    <?php else: ?>
        <div class="stat-card">
            <div class="stat-label">Enrolled Courses</div>
            <div class="stat-value"><?= $courseCount ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Pending Assignments</div>
            <div class="stat-value"><?= $pendingAssignments ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Quizzes Completed</div>
            <div class="stat-value"><?= $completedQuizzes ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Graded Assignments</div>
            <div class="stat-value"><?= $gradedCount ?></div>
        </div>
    <?php endif; ?>
</section>

<section class="card">
    <div class="card-header">
        <h3><?= $user['role'] === 'teacher' ? 'Your Courses' : 'Enrolled Courses' ?></h3>
        <a href="courses.php" class="btn btn-outline btn-sm">View All</a>
    </div>

    <?php if (empty($courses)): ?>
        <div class="empty-state">
            <p><?= $user['role'] === 'teacher' ? 'You have not created any courses yet.' : 'You are not enrolled in any courses yet.' ?></p>
            <a href="courses.php" class="btn btn-primary btn-sm"><?= $user['role'] === 'teacher' ? 'Create First Course' : 'Explore Catalog' ?></a>
        </div>
    <?php else: ?>
        <div class="cards-grid">
            <?php foreach ($courses as $c): ?>
                <div class="course-card">
                    <div class="course-top">
                        <span class="badge badge-code"><?= htmlspecialchars($c['course_code']) ?></span>
                        <span class="muted small"><?= htmlspecialchars($c['category']) ?></span>
                    </div>
                    <h4><?= htmlspecialchars($c['title']) ?></h4>
                    <p class="muted small clamp-2"><?= htmlspecialchars($c['description'] ?: 'No description provided.') ?></p>
                    <?php if (isset($c['teacher_name'])): ?>
                        <div class="muted small" style="margin-top:8px;">Instructor: <?= htmlspecialchars($c['teacher_name']) ?></div>
                    <?php endif; ?>
                    <div class="card-actions">
                        <a href="course_detail.php?id=<?= (int) $c['id'] ?>" class="btn btn-primary btn-sm">Open Course</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
