<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';
requireLogin();

$user = currentUser();
$pdo = getDB();
$pageTitle = 'Assignments';

$teacherCourses = [];
if ($user['role'] === 'teacher') {
    $stmt = $pdo->prepare('SELECT id, course_code, title FROM courses WHERE teacher_id = ? ORDER BY title ASC');
    $stmt->execute([$user['id']]);
    $teacherCourses = $stmt->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="toolbar">
    <div class="search-box">
        <input type="text" id="assignmentSearch" placeholder="Search assignments...">
    </div>
    <?php if ($user['role'] === 'teacher'): ?>
        <button type="button" class="btn btn-primary" onclick="openModal('createAssignmentModal')">+ Create Assignment</button>
    <?php endif; ?>
</div>

<div id="assignmentsList" class="list-stack">
    <div class="muted">Loading assignments...</div>
</div>

<?php if ($user['role'] === 'teacher'): ?>
<!-- Create Assignment Modal -->
<div class="modal" id="createAssignmentModal">
    <div class="modal-backdrop" onclick="closeModal('createAssignmentModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h3>Create Assignment</h3>
            <button type="button" class="icon-btn" onclick="closeModal('createAssignmentModal')">&times;</button>
        </div>
        <form id="createAssignmentForm">
            <div class="form-group">
                <label for="assignCourse">Course</label>
                <select id="assignCourse" name="course_id" required>
                    <option value="">Select a course...</option>
                    <?php foreach ($teacherCourses as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= htmlspecialchars($c['course_code'] . ' — ' . $c['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="assignTitle">Assignment Title</label>
                <input type="text" id="assignTitle" name="title" placeholder="e.g. Week 2 Lab Report" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="assignDue">Due Date</label>
                    <input type="datetime-local" id="assignDue" name="due_date" required>
                </div>
                <div class="form-group">
                    <label for="assignMax">Max Marks</label>
                    <input type="number" id="assignMax" name="max_marks" value="100" min="1" required>
                </div>
            </div>
            <div class="form-group">
                <label for="assignDesc">Instructions</label>
                <textarea id="assignDesc" name="description" rows="3" placeholder="Assignment instructions and requirements..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('createAssignmentModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Publish Assignment</button>
            </div>
        </form>
    </div>
</div>

<!-- View & Grade Submissions Modal -->
<div class="modal" id="submissionsModal">
    <div class="modal-backdrop" onclick="closeModal('submissionsModal')"></div>
    <div class="modal-dialog modal-lg">
        <div class="modal-header">
            <h3 id="submissionsModalTitle">Student Submissions</h3>
            <button type="button" class="icon-btn" onclick="closeModal('submissionsModal')">&times;</button>
        </div>
        <div id="submissionsContainer" class="list-stack">
            <div class="muted">Loading submissions...</div>
        </div>
    </div>
</div>
<?php else: ?>
<!-- Student Submit Assignment Modal -->
<div class="modal" id="submitAssignmentModal">
    <div class="modal-backdrop" onclick="closeModal('submitAssignmentModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 id="submitModalTitle">Submit Assignment</h3>
            <button type="button" class="icon-btn" onclick="closeModal('submitAssignmentModal')">&times;</button>
        </div>
        <form id="submitAssignmentForm" enctype="multipart/form-data">
            <input type="hidden" id="submitAssignmentId" name="assignment_id">
            <div class="form-group">
                <label for="subText">Written Response / Notes</label>
                <textarea id="subText" name="submission_text" rows="4" placeholder="Enter your answer or notes..."></textarea>
            </div>
            <div class="form-group">
                <label for="subFile">Attach File (Optional)</label>
                <input type="file" id="subFile" name="submission_file">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('submitAssignmentModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Submit Work</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
window.LMS_PAGE = 'assignments';
window.LMS_ROLE = <?= json_encode($user['role']) ?>;
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
