<?php
require_once __DIR__ . '/includes/auth_check.php';
requireLogin();
$user = currentUser();
$pageTitle = 'Courses & Materials';
require_once __DIR__ . '/includes/header.php';
?>

<div class="toolbar">
    <div class="search-box">
        <input type="text" id="courseSearch" placeholder="Search courses by title, code, or category...">
    </div>
    <?php if ($user['role'] === 'teacher'): ?>
        <button type="button" class="btn btn-primary" onclick="openModal('createCourseModal')">+ Create Course</button>
    <?php endif; ?>
</div>

<div id="coursesGrid" class="cards-grid">
    <div class="muted">Loading courses...</div>
</div>

<?php if ($user['role'] === 'teacher'): ?>
<!-- Create Course Modal -->
<div class="modal" id="createCourseModal">
    <div class="modal-backdrop" onclick="closeModal('createCourseModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h3>Create New Course</h3>
            <button type="button" class="icon-btn" onclick="closeModal('createCourseModal')">&times;</button>
        </div>
        <form id="createCourseForm">
            <div class="form-row">
                <div class="form-group">
                    <label for="courseCode">Course Code</label>
                    <input type="text" id="courseCode" name="course_code" placeholder="e.g. CS102" required>
                </div>
                <div class="form-group">
                    <label for="courseCategory">Category</label>
                    <input type="text" id="courseCategory" name="category" placeholder="e.g. Computer Science" value="General">
                </div>
            </div>
            <div class="form-group">
                <label for="courseTitle">Course Title</label>
                <input type="text" id="courseTitle" name="title" placeholder="e.g. Introduction to Algorithms" required>
            </div>
            <div class="form-group">
                <label for="courseDesc">Description</label>
                <textarea id="courseDesc" name="description" rows="3" placeholder="Brief overview of what students will learn..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('createCourseModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Course</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
window.LMS_PAGE = 'courses';
window.LMS_ROLE = <?= json_encode($user['role']) ?>;
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
