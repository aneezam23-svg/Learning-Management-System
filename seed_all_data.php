<?php
/**
 * Populate all remaining LMS tables:
 * materials, assignments, submissions, quizzes, quiz_questions, and quiz_attempts.
 * Visit http://localhost/lms/seed_all_data.php once in your browser.
 */

require_once __DIR__ . '/config/db.php';

$pdo = getDB();
$messages = [];
$hasError = false;

try {
    $courses = $pdo->query('SELECT id, teacher_id, course_code, title FROM courses ORDER BY id ASC')->fetchAll();
    if (empty($courses)) {
        throw new RuntimeException('No courses found. Run setup.php or seed_courses.php first.');
    }

    $matCount = 0;
    $assignCount = 0;
    $subCount = 0;
    $quizCount = 0;
    $qCount = 0;
    $attemptCount = 0;

    $stmtCheckMat    = $pdo->prepare('SELECT COUNT(*) FROM materials WHERE course_id = ?');
    $stmtInsertMat   = $pdo->prepare('INSERT INTO materials (course_id, teacher_id, title, description, external_url) VALUES (?, ?, ?, ?, ?)');

    $stmtCheckAssign = $pdo->prepare('SELECT id FROM assignments WHERE course_id = ?');
    $stmtInsertAssign = $pdo->prepare('INSERT INTO assignments (course_id, teacher_id, title, description, due_date, max_marks) VALUES (?, ?, ?, ?, ?, ?)');

    $stmtCheckQuiz   = $pdo->prepare('SELECT id FROM quizzes WHERE course_id = ?');
    $stmtInsertQuiz  = $pdo->prepare('INSERT INTO quizzes (course_id, teacher_id, title, description, time_limit_minutes) VALUES (?, ?, ?, ?, ?)');
    $stmtInsertQ     = $pdo->prepare('INSERT INTO quiz_questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, points) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');

    $stmtEnrolled    = $pdo->prepare('SELECT student_id FROM enrollments WHERE course_id = ?');
    $stmtInsertSub   = $pdo->prepare('
        INSERT IGNORE INTO submissions (assignment_id, student_id, submission_text, marks_obtained, feedback, status, graded_at)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    $stmtInsertAttempt = $pdo->prepare('
        INSERT IGNORE INTO quiz_attempts (quiz_id, student_id, score, total_points, answers_json)
        VALUES (?, ?, ?, ?, ?)
    ');

    $feedbackPool = [
        'Great work! Clean structure and clear explanation.',
        'Well done. Meets all assignment requirements.',
        'Good effort. Review edge cases for full marks.',
        'Solid submission with accurate implementation.',
    ];

    foreach ($courses as $idx => $course) {
        $cid = (int) $course['id'];
        $tid = (int) $course['teacher_id'];
        $code = $course['course_code'];
        $title = $course['title'];

        // 1. Seed Study Materials (2 per course if empty)
        $stmtCheckMat->execute([$cid]);
        if ((int) $stmtCheckMat->fetchColumn() === 0) {
            $stmtInsertMat->execute([
                $cid,
                $tid,
                "$code Lecture Notes: Core Concepts",
                "Comprehensive study guide covering the foundational topics of $title.",
                'https://developer.mozilla.org/en-US/docs/Learn'
            ]);
            $stmtInsertMat->execute([
                $cid,
                $tid,
                "$code Practice Exercises & Examples",
                "Worked examples and practice problems for $title.",
                'https://www.w3schools.com/'
            ]);
            $matCount += 2;
        }

        // 2. Seed Assignments (1 per course if none)
        $stmtCheckAssign->execute([$cid]);
        $assignmentIds = $stmtCheckAssign->fetchAll(PDO::FETCH_COLUMN);
        if (empty($assignmentIds)) {
            $due = date('Y-m-d H:i:s', strtotime('+' . (5 + ($idx % 10)) . ' days'));
            $stmtInsertAssign->execute([
                $cid,
                $tid,
                "$code Practical Assignment",
                "Complete the lab exercises and submit a brief summary report for $title.",
                $due,
                100
            ]);
            $assignmentIds[] = (int) $pdo->lastInsertId();
            $assignCount++;
        }

        // 3. Seed Quizzes & Questions (1 quiz with 3 questions per course if none)
        $stmtCheckQuiz->execute([$cid]);
        $quizIds = $stmtCheckQuiz->fetchAll(PDO::FETCH_COLUMN);
        if (empty($quizIds)) {
            $stmtInsertQuiz->execute([
                $cid,
                $tid,
                "$code Checkpoint Quiz",
                "Assess your understanding of key concepts in $title.",
                15
            ]);
            $qid = (int) $pdo->lastInsertId();
            $quizIds[] = $qid;
            $quizCount++;

            $stmtInsertQ->execute([$qid, "Which best describes a core goal of $title?", 'Ignoring requirements', 'Structured problem solving', 'Random guessing', 'Skipping testing', 'B', 5]);
            $stmtInsertQ->execute([$qid, "In $code, what helps maintain high quality work?", 'No documentation', 'Consistent practice & review', 'Hardcoding everything', 'Avoiding feedback', 'B', 5]);
            $stmtInsertQ->execute([$qid, "Before submitting work in $code, what should you verify?", 'Nothing at all', 'Only the file name', 'Correctness and completeness', 'Only the font color', 'C', 5]);
            $qCount += 3;
        }

        // 4. Seed Submissions & Quiz Attempts for enrolled students
        $stmtEnrolled->execute([$cid]);
        $studentIds = $stmtEnrolled->fetchAll(PDO::FETCH_COLUMN);

        foreach ($studentIds as $sIdx => $sid) {
            $sid = (int) $sid;

            // Submissions
            foreach ($assignmentIds as $aid) {
                $aid = (int) $aid;
                $isGraded = ($sIdx % 3 !== 0); // Mix of graded and pending submissions
                $marks = $isGraded ? (75 + (($sid + $aid) % 25)) : null;
                $fb = $isGraded ? $feedbackPool[($sid + $aid) % count($feedbackPool)] : null;
                $status = $isGraded ? 'graded' : 'submitted';
                $gradedAt = $isGraded ? date('Y-m-d H:i:s') : null;

                $stmtInsertSub->execute([
                    $aid,
                    $sid,
                    "Completed $code practical assignment with documented solution and test cases.",
                    $marks,
                    $fb,
                    $status,
                    $gradedAt
                ]);
                if ($stmtInsertSub->rowCount() > 0) {
                    $subCount++;
                }
            }

            // Quiz Attempts
            foreach ($quizIds as $qzId) {
                $qzId = (int) $qzId;
                $qs = $pdo->query("SELECT id, correct_option, points FROM quiz_questions WHERE quiz_id = $qzId ORDER BY id ASC")->fetchAll();
                if (empty($qs)) {
                    continue;
                }
                $answers = [];
                $score = 0;
                $totalPts = 0;
                foreach ($qs as $qIdx => $qRow) {
                    $pts = (int) $qRow['points'];
                    $totalPts += $pts;
                    // Give realistic mostly-correct answers
                    $chosen = (($sid + $qIdx) % 4 === 0) ? 'A' : $qRow['correct_option'];
                    $answers[(string) $qRow['id']] = $chosen;
                    if ($chosen === $qRow['correct_option']) {
                        $score += $pts;
                    }
                }
                $stmtInsertAttempt->execute([
                    $qzId,
                    $sid,
                    $score,
                    $totalPts,
                    json_encode($answers)
                ]);
                if ($stmtInsertAttempt->rowCount() > 0) {
                    $attemptCount++;
                }
            }
        }
    }

    $messages[] = "Added $matCount study material(s), $assignCount assignment(s), and $subCount student submission(s).";
    $messages[] = "Added $quizCount quiz(zes), $qCount quiz question(s), and $attemptCount quiz attempt(s).";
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
    <title>Seed All Tables — LMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
    <div class="auth-card" style="max-width: 560px;">
        <div class="brand-header">
            <div class="brand-logo">LMS</div>
            <h1>Seed All LMS Tables</h1>
            <p class="muted">Materials, Assignments, Submissions, Quizzes &amp; Attempts</p>
        </div>
        <div>
            <?php foreach ($messages as $msg): ?>
                <div class="alert <?= $hasError ? 'alert-error' : 'alert-success' ?>">
                    <?= htmlspecialchars($msg) ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div style="margin-top: 20px; text-align: center;">
            <a href="results.php" class="btn btn-primary">View Results &amp; Grades</a>
        </div>
    </div>
</body>
</html>
