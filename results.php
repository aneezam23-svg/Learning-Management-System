<?php
require_once __DIR__ . '/includes/auth_check.php';
requireLogin();
$user = currentUser();
$pageTitle = 'Results & Grades';
require_once __DIR__ . '/includes/header.php';
?>

<section class="stats-grid" id="resultsSummaryGrid">
    <div class="stat-card">
        <div class="stat-label">Assignment Submissions</div>
        <div class="stat-value" id="statAssignCount">—</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Quiz Attempts</div>
        <div class="stat-value" id="statQuizCount">—</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Average Quiz Score</div>
        <div class="stat-value" id="statQuizAvg">—</div>
    </div>
</section>

<section class="card">
    <div class="card-header">
        <h3>Assignment Results</h3>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <?php if ($user['role'] === 'teacher'): ?>
                        <th>Student</th>
                    <?php endif; ?>
                    <th>Course</th>
                    <th>Assignment</th>
                    <th>Status</th>
                    <th>Score</th>
                    <th>Feedback</th>
                </tr>
            </thead>
            <tbody id="assignmentResultsBody">
                <tr><td colspan="6" class="muted">Loading assignment results...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<section class="card" style="margin-top: 20px;">
    <div class="card-header">
        <h3>Quiz Results</h3>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <?php if ($user['role'] === 'teacher'): ?>
                        <th>Student</th>
                    <?php endif; ?>
                    <th>Course</th>
                    <th>Quiz</th>
                    <th>Score</th>
                    <th>Percentage</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody id="quizResultsBody">
                <tr><td colspan="6" class="muted">Loading quiz results...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<script>
window.LMS_PAGE = 'results';
window.LMS_ROLE = <?= json_encode($user['role']) ?>;
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
