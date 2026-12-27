<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';
requireLogin();

$user = currentUser();
$pdo = getDB();
$pageTitle = 'Quizzes';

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
        <input type="text" id="quizSearch" placeholder="Search quizzes...">
    </div>
    <?php if ($user['role'] === 'teacher'): ?>
        <button type="button" class="btn btn-primary" onclick="openCreateQuizModal()">+ Create Quiz</button>
    <?php endif; ?>
</div>

<div id="quizzesList" class="cards-grid">
    <div class="muted">Loading quizzes...</div>
</div>

<?php if ($user['role'] === 'teacher'): ?>
<!-- Create Quiz Modal -->
<div class="modal" id="createQuizModal">
    <div class="modal-backdrop" onclick="closeModal('createQuizModal')"></div>
    <div class="modal-dialog modal-lg">
        <div class="modal-header">
            <h3>Create Multiple-Choice Quiz</h3>
            <button type="button" class="icon-btn" onclick="closeModal('createQuizModal')">&times;</button>
        </div>
        <form id="createQuizForm">
            <div class="form-row">
                <div class="form-group">
                    <label for="quizCourse">Course</label>
                    <select id="quizCourse" name="course_id" required>
                        <option value="">Select a course...</option>
                        <?php foreach ($teacherCourses as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= htmlspecialchars($c['course_code'] . ' — ' . $c['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="quizTime">Time Limit (Minutes)</label>
                    <input type="number" id="quizTime" name="time_limit_minutes" value="15" min="1" required>
                </div>
            </div>
            <div class="form-group">
                <label for="quizTitle">Quiz Title</label>
                <input type="text" id="quizTitle" name="title" placeholder="e.g. Midterm Checkpoint Quiz" required>
            </div>
            <div class="form-group">
                <label for="quizDesc">Description</label>
                <textarea id="quizDesc" name="description" rows="2" placeholder="Instructions for students..."></textarea>
            </div>

            <div class="questions-builder-header">
                <h4>Questions</h4>
                <button type="button" class="btn btn-outline btn-sm" onclick="addQuestionBlock()">+ Add Question</button>
            </div>
            <div id="questionsContainer" class="list-stack"></div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('createQuizModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Publish Quiz</button>
            </div>
        </form>
    </div>
</div>

<!-- View Quiz Attempts Modal -->
<div class="modal" id="quizAttemptsModal">
    <div class="modal-backdrop" onclick="closeModal('quizAttemptsModal')"></div>
    <div class="modal-dialog modal-lg">
        <div class="modal-header">
            <h3 id="attemptsModalTitle">Quiz Results</h3>
            <button type="button" class="icon-btn" onclick="closeModal('quizAttemptsModal')">&times;</button>
        </div>
        <div id="quizAttemptsContainer"></div>
    </div>
</div>
<?php else: ?>
<!-- Student Take / Review Quiz Modal -->
<div class="modal" id="takeQuizModal">
    <div class="modal-backdrop" onclick="closeModal('takeQuizModal')"></div>
    <div class="modal-dialog modal-lg">
        <div class="modal-header">
            <div>
                <h3 id="takeQuizTitle">Quiz</h3>
                <div id="quizTimerBadge" class="badge badge-code" style="margin-top:4px;display:none;"></div>
            </div>
            <button type="button" class="icon-btn" onclick="closeQuizModal()">&times;</button>
        </div>
        <div id="takeQuizBody"></div>
    </div>
</div>
<?php endif; ?>

<script>
window.LMS_PAGE = 'quizzes';
window.LMS_ROLE = <?= json_encode($user['role']) ?>;
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
