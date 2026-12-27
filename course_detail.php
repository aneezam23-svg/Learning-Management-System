<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';
requireLogin();

$user = currentUser();
$pdo = getDB();
$courseId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('
    SELECT c.*, u.full_name AS teacher_name
    FROM courses c
    JOIN users u ON u.id = c.teacher_id
    WHERE c.id = ?
');
$stmt->execute([$courseId]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: courses.php');
    exit;
}

$isOwner = ($user['role'] === 'teacher' && (int) $course['teacher_id'] === $user['id']);
$isEnrolled = false;
if ($user['role'] === 'student') {
    $eStmt = $pdo->prepare('SELECT id FROM enrollments WHERE course_id = ? AND student_id = ?');
    $eStmt->execute([$courseId, $user['id']]);
    $isEnrolled = (bool) $eStmt->fetch();
}

$pageTitle = $course['course_code'] . ': ' . $course['title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb">
    <a href="courses.php">&larr; Back to Courses</a>
</div>

<section class="card">
    <div class="course-detail-header">
        <div>
            <span class="badge badge-code"><?= htmlspecialchars($course['course_code']) ?></span>
            <span class="muted small" style="margin-left:8px;"><?= htmlspecialchars($course['category']) ?></span>
            <h2 style="margin-top:8px;"><?= htmlspecialchars($course['title']) ?></h2>
            <p class="muted"><?= htmlspecialchars($course['description'] ?: 'No description provided.') ?></p>
            <p class="small muted">Instructor: <strong><?= htmlspecialchars($course['teacher_name']) ?></strong></p>
        </div>
        <?php if ($isOwner): ?>
            <button type="button" class="btn btn-primary" onclick="openModal('uploadMaterialModal')">+ Upload Material</button>
        <?php elseif ($user['role'] === 'student' && !$isEnrolled): ?>
            <button type="button" class="btn btn-primary" onclick="enrollCourse(<?= $courseId ?>, true)">Enroll in Course</button>
        <?php elseif ($user['role'] === 'student' && $isEnrolled): ?>
            <span class="badge badge-success">Enrolled</span>
        <?php endif; ?>
    </div>
</section>

<section class="card" style="margin-top: 20px;">
    <div class="card-header">
        <h3>Study Materials</h3>
    </div>
    <div id="materialsList" class="list-stack">
        <div class="muted">Loading study materials...</div>
    </div>
</section>

<?php if ($isOwner): ?>
<div class="modal" id="uploadMaterialModal">
    <div class="modal-backdrop" onclick="closeModal('uploadMaterialModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h3>Upload Study Material</h3>
            <button type="button" class="icon-btn" onclick="closeModal('uploadMaterialModal')">&times;</button>
        </div>
        <form id="uploadMaterialForm" enctype="multipart/form-data">
            <input type="hidden" name="course_id" value="<?= $courseId ?>">
            <div class="form-group">
                <label for="matTitle">Material Title</label>
                <input type="text" id="matTitle" name="title" placeholder="e.g. Week 1 Lecture Slides" required>
            </div>
            <div class="form-group">
                <label for="matDesc">Description</label>
                <textarea id="matDesc" name="description" rows="2" placeholder="Optional notes for students..."></textarea>
            </div>
            <div class="form-group">
                <label for="matFile">Upload File (PDF, DOC, PPT, ZIP, Image)</label>
                <input type="file" id="matFile" name="material_file">
            </div>
            <div class="form-group">
                <label for="matUrl">Or External Resource URL</label>
                <input type="url" id="matUrl" name="external_url" placeholder="https://example.com/resource">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('uploadMaterialModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Material</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
window.LMS_PAGE = 'course_detail';
window.LMS_COURSE_ID = <?= $courseId ?>;
window.LMS_IS_OWNER = <?= $isOwner ? 'true' : 'false' ?>;
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
