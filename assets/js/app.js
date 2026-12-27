/**
 * EduFlow LMS — Frontend JavaScript Controller
 */

function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 3500);
}

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('open');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('open');
}

// Mobile Sidebar Toggle
document.getElementById('mobileMenuBtn')?.addEventListener('click', () => {
    document.getElementById('sidebar')?.classList.toggle('open');
});

/* =========================================================
 * COURSES PAGE
 * ========================================================= */
let allCourses = [];

async function loadCourses() {
    const grid = document.getElementById('coursesGrid');
    if (!grid) return;
    const res = await fetch('api/courses.php');
    const data = await res.json();
    if (!data.success) {
        grid.innerHTML = `<div class="alert alert-error">${escapeHtml(data.message)}</div>`;
        return;
    }
    allCourses = data.courses || [];
    renderCourses(allCourses);
}

function renderCourses(list) {
    const grid = document.getElementById('coursesGrid');
    if (!grid) return;
    if (list.length === 0) {
        grid.innerHTML = `<div class="empty-state card"><p>No courses found.</p></div>`;
        return;
    }
    const role = window.LMS_ROLE;
    grid.innerHTML = list.map(c => {
        const isEnrolled = Number(c.is_enrolled) === 1;
        let actionBtns = `<a href="course_detail.php?id=${c.id}" class="btn btn-primary btn-sm">Open Course</a>`;
        if (role === 'student') {
            actionBtns += isEnrolled
                ? `<button class="btn btn-outline btn-sm" onclick="unenrollCourse(${c.id})">Unenroll</button>`
                : `<button class="btn btn-outline btn-sm" onclick="enrollCourse(${c.id})">Enroll</button>`;
        } else if (role === 'teacher') {
            actionBtns += `<button class="btn btn-danger btn-sm" onclick="deleteCourse(${c.id})">Delete</button>`;
        }
        return `
            <div class="course-card">
                <div class="course-top">
                    <span class="badge badge-code">${escapeHtml(c.course_code)}</span>
                    <span class="muted small">${escapeHtml(c.category)}</span>
                </div>
                <h4>${escapeHtml(c.title)}</h4>
                <p class="muted small clamp-2">${escapeHtml(c.description || 'No description provided.')}</p>
                <div class="muted small" style="margin-top:6px;">
                    ${role === 'teacher'
                        ? `${c.student_count} student(s) &bull; ${c.material_count} material(s)`
                        : `Instructor: ${escapeHtml(c.teacher_name)} &bull; ${c.material_count} material(s)`}
                </div>
                <div class="card-actions">${actionBtns}</div>
            </div>
        `;
    }).join('');
}

async function enrollCourse(courseId, reloadPage = false) {
    const res = await fetch('api/courses.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'enroll', course_id: courseId })
    });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) {
        if (reloadPage) location.reload();
        else loadCourses();
    }
}

async function unenrollCourse(courseId) {
    const res = await fetch('api/courses.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'unenroll', course_id: courseId })
    });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) loadCourses();
}

async function deleteCourse(courseId) {
    if (!confirm('Delete this course and all its materials, assignments, and quizzes?')) return;
    const res = await fetch('api/courses.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete', course_id: courseId })
    });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) loadCourses();
}

document.getElementById('courseSearch')?.addEventListener('input', e => {
    const q = e.target.value.toLowerCase();
    renderCourses(allCourses.filter(c =>
        c.title.toLowerCase().includes(q) ||
        c.course_code.toLowerCase().includes(q) ||
        c.category.toLowerCase().includes(q)
    ));
});

document.getElementById('createCourseForm')?.addEventListener('submit', async e => {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(e.target).entries());
    payload.action = 'create';
    const res = await fetch('api/courses.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) {
        e.target.reset();
        closeModal('createCourseModal');
        loadCourses();
    }
});

/* =========================================================
 * COURSE DETAIL & MATERIALS
 * ========================================================= */
async function loadMaterials() {
    const container = document.getElementById('materialsList');
    if (!container) return;
    const res = await fetch(`api/materials.php?course_id=${window.LMS_COURSE_ID}`);
    const data = await res.json();
    if (!data.success) {
        container.innerHTML = `<div class="alert alert-error">${escapeHtml(data.message)}</div>`;
        return;
    }
    const list = data.materials || [];
    if (list.length === 0) {
        container.innerHTML = `<div class="empty-state"><p>No study materials uploaded yet.</p></div>`;
        return;
    }
    container.innerHTML = list.map(m => `
        <div class="list-item">
            <div>
                <h4>${escapeHtml(m.title)}</h4>
                <p class="muted small">${escapeHtml(m.description || '')}</p>
                <div class="muted small" style="margin-top:4px;">Uploaded ${escapeHtml(m.created_at)}</div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                ${m.file_path ? `<a href="${escapeHtml(m.file_path)}" target="_blank" class="btn btn-primary btn-sm">Download File</a>` : ''}
                ${m.external_url ? `<a href="${escapeHtml(m.external_url)}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Open Link</a>` : ''}
                ${window.LMS_IS_OWNER ? `<button class="btn btn-danger btn-sm" onclick="deleteMaterial(${m.id})">Delete</button>` : ''}
            </div>
        </div>
    `).join('');
}

async function deleteMaterial(id) {
    if (!confirm('Remove this study material?')) return;
    const res = await fetch('api/materials.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete', material_id: id })
    });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) loadMaterials();
}

document.getElementById('uploadMaterialForm')?.addEventListener('submit', async e => {
    e.preventDefault();
    const formData = new FormData(e.target);
    formData.append('action', 'upload');
    const res = await fetch('api/materials.php', { method: 'POST', body: formData });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) {
        e.target.reset();
        closeModal('uploadMaterialModal');
        loadMaterials();
    }
});

/* =========================================================
 * ASSIGNMENTS PAGE
 * ========================================================= */
let allAssignments = [];

async function loadAssignments() {
    const container = document.getElementById('assignmentsList');
    if (!container) return;
    const res = await fetch('api/assignments.php');
    const data = await res.json();
    if (!data.success) {
        container.innerHTML = `<div class="alert alert-error">${escapeHtml(data.message)}</div>`;
        return;
    }
    allAssignments = data.assignments || [];
    renderAssignments(allAssignments);
}

function renderAssignments(list) {
    const container = document.getElementById('assignmentsList');
    if (!container) return;
    if (list.length === 0) {
        container.innerHTML = `<div class="empty-state card"><p>No assignments available.</p></div>`;
        return;
    }
    const role = window.LMS_ROLE;
    container.innerHTML = list.map(a => {
        if (role === 'teacher') {
            return `
                <div class="list-item">
                    <div>
                        <span class="badge badge-code">${escapeHtml(a.course_code)}</span>
                        <h4 style="margin-top:6px;">${escapeHtml(a.title)}</h4>
                        <p class="muted small">${escapeHtml(a.description || '')}</p>
                        <div class="muted small" style="margin-top:6px;">
                            Due: ${escapeHtml(a.due_date)} &bull; Max Marks: ${a.max_marks} &bull;
                            Submissions: ${a.submission_count} (${a.graded_count} graded)
                        </div>
                    </div>
                    <div style="display:flex;gap:8px;flex-shrink:0;">
                        <button class="btn btn-primary btn-sm" onclick="viewSubmissions(${a.id}, '${escapeHtml(a.title)}')">Submissions</button>
                        <button class="btn btn-danger btn-sm" onclick="deleteAssignment(${a.id})">Delete</button>
                    </div>
                </div>
            `;
        } else {
            let statusBadge = `<span class="badge badge-warning">Pending</span>`;
            if (a.submission_status === 'submitted') statusBadge = `<span class="badge badge-code">Submitted</span>`;
            if (a.submission_status === 'graded') statusBadge = `<span class="badge badge-success">Graded: ${a.marks_obtained} / ${a.max_marks}</span>`;
            return `
                <div class="list-item">
                    <div>
                        <div style="display:flex;gap:8px;align-items:center;">
                            <span class="badge badge-code">${escapeHtml(a.course_code)}</span>
                            ${statusBadge}
                        </div>
                        <h4 style="margin-top:6px;">${escapeHtml(a.title)}</h4>
                        <p class="muted small">${escapeHtml(a.description || '')}</p>
                        <div class="muted small" style="margin-top:6px;">Due: ${escapeHtml(a.due_date)} &bull; Max Marks: ${a.max_marks}</div>
                        ${a.feedback ? `<div class="alert alert-success" style="margin-top:8px;margin-bottom:0;"><strong>Feedback:</strong> ${escapeHtml(a.feedback)}</div>` : ''}
                    </div>
                    <div style="flex-shrink:0;">
                        <button class="btn btn-primary btn-sm" onclick="openSubmitModal(${a.id}, '${escapeHtml(a.title)}')">
                            ${a.submission_id ? 'Update Submission' : 'Submit Work'}
                        </button>
                    </div>
                </div>
            `;
        }
    }).join('');
}

document.getElementById('assignmentSearch')?.addEventListener('input', e => {
    const q = e.target.value.toLowerCase();
    renderAssignments(allAssignments.filter(a =>
        a.title.toLowerCase().includes(q) || a.course_code.toLowerCase().includes(q)
    ));
});

document.getElementById('createAssignmentForm')?.addEventListener('submit', async e => {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(e.target).entries());
    payload.action = 'create';
    const res = await fetch('api/assignments.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) {
        e.target.reset();
        closeModal('createAssignmentModal');
        loadAssignments();
    }
});

function openSubmitModal(assignmentId, title) {
    document.getElementById('submitAssignmentId').value = assignmentId;
    document.getElementById('submitModalTitle').textContent = `Submit: ${title}`;
    openModal('submitAssignmentModal');
}

document.getElementById('submitAssignmentForm')?.addEventListener('submit', async e => {
    e.preventDefault();
    const formData = new FormData(e.target);
    formData.append('action', 'submit');
    const res = await fetch('api/assignments.php', { method: 'POST', body: formData });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) {
        e.target.reset();
        closeModal('submitAssignmentModal');
        loadAssignments();
    }
});

async function viewSubmissions(assignmentId, title) {
    document.getElementById('submissionsModalTitle').textContent = `Submissions: ${title}`;
    const container = document.getElementById('submissionsContainer');
    container.innerHTML = `<div class="muted">Loading...</div>`;
    openModal('submissionsModal');

    const res = await fetch(`api/assignments.php?action=submissions&assignment_id=${assignmentId}`);
    const data = await res.json();
    const subs = data.submissions || [];
    if (subs.length === 0) {
        container.innerHTML = `<div class="empty-state"><p>No student submissions yet.</p></div>`;
        return;
    }
    container.innerHTML = subs.map(s => `
        <div class="question-block">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <strong>${escapeHtml(s.student_name)} <span class="muted small">(${escapeHtml(s.student_email)})</span></strong>
                <span class="badge ${s.status === 'graded' ? 'badge-success' : 'badge-warning'}">${escapeHtml(s.status)}</span>
            </div>
            <p class="small" style="margin:8px 0;">${escapeHtml(s.submission_text || 'No written text.')}</p>
            ${s.file_path ? `<a href="${escapeHtml(s.file_path)}" target="_blank" class="btn btn-outline btn-sm">Download Attachment</a>` : ''}
            <form onsubmit="gradeSubmission(event, ${s.id})" style="margin-top:12px;display:grid;grid-template-columns:120px 1fr auto;gap:8px;align-items:center;">
                <input type="number" name="marks_obtained" step="0.5" min="0" max="${s.max_marks}" value="${s.marks_obtained ?? ''}" placeholder="Marks / ${s.max_marks}" required style="padding:8px;border:1px solid var(--border);border-radius:6px;">
                <input type="text" name="feedback" value="${escapeHtml(s.feedback || '')}" placeholder="Feedback for student..." style="padding:8px;border:1px solid var(--border);border-radius:6px;">
                <button type="submit" class="btn btn-primary btn-sm">Save Grade</button>
            </form>
        </div>
    `).join('');
}

async function gradeSubmission(e, submissionId) {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(e.target).entries());
    payload.action = 'grade';
    payload.submission_id = submissionId;
    const res = await fetch('api/assignments.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) loadAssignments();
}

async function deleteAssignment(id) {
    if (!confirm('Delete this assignment?')) return;
    const res = await fetch('api/assignments.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete', assignment_id: id })
    });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) loadAssignments();
}

/* =========================================================
 * QUIZZES PAGE
 * ========================================================= */
let allQuizzes = [];
let quizTimerInterval = null;

async function loadQuizzes() {
    const container = document.getElementById('quizzesList');
    if (!container) return;
    const res = await fetch('api/quizzes.php');
    const data = await res.json();
    if (!data.success) {
        container.innerHTML = `<div class="alert alert-error">${escapeHtml(data.message)}</div>`;
        return;
    }
    allQuizzes = data.quizzes || [];
    renderQuizzes(allQuizzes);
}

function renderQuizzes(list) {
    const container = document.getElementById('quizzesList');
    if (!container) return;
    if (list.length === 0) {
        container.innerHTML = `<div class="empty-state card"><p>No quizzes found.</p></div>`;
        return;
    }
    const role = window.LMS_ROLE;
    container.innerHTML = list.map(q => {
        if (role === 'teacher') {
            return `
                <div class="course-card">
                    <div class="course-top">
                        <span class="badge badge-code">${escapeHtml(q.course_code)}</span>
                        <span class="muted small">${q.time_limit_minutes} min</span>
                    </div>
                    <h4>${escapeHtml(q.title)}</h4>
                    <p class="muted small clamp-2">${escapeHtml(q.description || '')}</p>
                    <div class="muted small">${q.question_count} questions &bull; ${q.total_points} pts &bull; ${q.attempt_count} attempt(s)</div>
                    <div class="card-actions">
                        <button class="btn btn-primary btn-sm" onclick="viewQuizAttempts(${q.id}, '${escapeHtml(q.title)}')">View Results</button>
                        <button class="btn btn-danger btn-sm" onclick="deleteQuiz(${q.id})">Delete</button>
                    </div>
                </div>
            `;
        } else {
            const attempted = q.attempt_score !== null;
            return `
                <div class="course-card">
                    <div class="course-top">
                        <span class="badge badge-code">${escapeHtml(q.course_code)}</span>
                        ${attempted
                            ? `<span class="badge badge-success">Score: ${q.attempt_score} / ${q.attempt_total}</span>`
                            : `<span class="muted small">${q.time_limit_minutes} min</span>`}
                    </div>
                    <h4>${escapeHtml(q.title)}</h4>
                    <p class="muted small clamp-2">${escapeHtml(q.description || '')}</p>
                    <div class="muted small">${q.question_count} questions &bull; ${q.total_points} pts</div>
                    <div class="card-actions">
                        <button class="btn btn-primary btn-sm" onclick="openQuizRunner(${q.id})">
                            ${attempted ? 'Review Quiz' : 'Start Quiz'}
                        </button>
                    </div>
                </div>
            `;
        }
    }).join('');
}

function openCreateQuizModal() {
    document.getElementById('questionsContainer').innerHTML = '';
    addQuestionBlock();
    openModal('createQuizModal');
}

function addQuestionBlock() {
    const container = document.getElementById('questionsContainer');
    const idx = container.children.length + 1;
    const div = document.createElement('div');
    div.className = 'question-block';
    div.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
            <strong>Question ${idx}</strong>
            <button type="button" class="btn btn-outline btn-sm" onclick="this.closest('.question-block').remove()">Remove</button>
        </div>
        <div class="form-group">
            <input type="text" class="q-text" placeholder="Enter question text..." required>
        </div>
        <div class="form-row">
            <div class="form-group"><input type="text" class="q-a" placeholder="Option A" required></div>
            <div class="form-group"><input type="text" class="q-b" placeholder="Option B" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><input type="text" class="q-c" placeholder="Option C" required></div>
            <div class="form-group"><input type="text" class="q-d" placeholder="Option D" required></div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Correct Option</label>
                <select class="q-correct">
                    <option value="A">Option A</option>
                    <option value="B">Option B</option>
                    <option value="C">Option C</option>
                    <option value="D">Option D</option>
                </select>
            </div>
            <div class="form-group">
                <label>Points</label>
                <input type="number" class="q-points" value="5" min="1" required>
            </div>
        </div>
    `;
    container.appendChild(div);
}

document.getElementById('createQuizForm')?.addEventListener('submit', async e => {
    e.preventDefault();
    const blocks = [...document.querySelectorAll('#questionsContainer .question-block')];
    const questions = blocks.map(b => ({
        question_text: b.querySelector('.q-text').value,
        option_a: b.querySelector('.q-a').value,
        option_b: b.querySelector('.q-b').value,
        option_c: b.querySelector('.q-c').value,
        option_d: b.querySelector('.q-d').value,
        correct_option: b.querySelector('.q-correct').value,
        points: Number(b.querySelector('.q-points').value)
    }));
    const payload = {
        action: 'create',
        course_id: document.getElementById('quizCourse').value,
        title: document.getElementById('quizTitle').value,
        description: document.getElementById('quizDesc').value,
        time_limit_minutes: document.getElementById('quizTime').value,
        questions
    };
    const res = await fetch('api/quizzes.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) {
        e.target.reset();
        closeModal('createQuizModal');
        loadQuizzes();
    }
});

async function openQuizRunner(quizId) {
    const res = await fetch(`api/quizzes.php?action=take&quiz_id=${quizId}`);
    const data = await res.json();
    if (!data.success) {
        showToast(data.message, 'error');
        return;
    }
    const { quiz, questions, attempt } = data;
    document.getElementById('takeQuizTitle').textContent = quiz.title;
    const body = document.getElementById('takeQuizBody');
    const timerBadge = document.getElementById('quizTimerBadge');

    if (attempt) {
        timerBadge.style.display = 'none';
        const savedAnswers = JSON.parse(attempt.answers_json || '{}');
        body.innerHTML = `
            <div class="alert alert-success">
                <strong>Completed!</strong> Your Score: ${attempt.score} / ${attempt.total_points}
            </div>
            <div class="list-stack">
                ${questions.map((q, i) => {
                    const userAns = savedAnswers[String(q.id)] || 'None';
                    const isCorrect = userAns === q.correct_option;
                    return `
                        <div class="question-block">
                            <strong>Q${i + 1}. ${escapeHtml(q.question_text)} (${q.points} pts)</strong>
                            <div class="small" style="margin-top:6px;">
                                Your Answer: <strong>${escapeHtml(userAns)}</strong> &bull;
                                Correct Answer: <strong>${escapeHtml(q.correct_option)}</strong>
                                <span class="badge ${isCorrect ? 'badge-success' : 'badge-warning'}" style="margin-left:6px;">
                                    ${isCorrect ? 'Correct' : 'Incorrect'}
                                </span>
                            </div>
                        </div>
                    `;
                }).join('')}
            </div>
        `;
        openModal('takeQuizModal');
        return;
    }

    // Start interactive quiz
    let remainingSec = Number(quiz.time_limit_minutes) * 60;
    timerBadge.style.display = 'inline-block';
    clearInterval(quizTimerInterval);
    const updateTimer = () => {
        const m = Math.floor(remainingSec / 60);
        const s = remainingSec % 60;
        timerBadge.textContent = `Time Left: ${m}:${String(s).padStart(2, '0')}`;
        if (remainingSec <= 0) {
            clearInterval(quizTimerInterval);
            document.getElementById('quizAttemptForm')?.requestSubmit();
        }
        remainingSec--;
    };
    updateTimer();
    quizTimerInterval = setInterval(updateTimer, 1000);

    body.innerHTML = `
        <form id="quizAttemptForm" class="list-stack">
            ${questions.map((q, i) => `
                <div class="question-block">
                    <strong>Q${i + 1}. ${escapeHtml(q.question_text)} <span class="muted small">(${q.points} pts)</span></strong>
                    ${['A', 'B', 'C', 'D'].map(opt => `
                        <label class="quiz-option-label">
                            <input type="radio" name="q_${q.id}" value="${opt}">
                            <span><strong>${opt}.</strong> ${escapeHtml(q['option_' + opt.toLowerCase()])}</span>
                        </label>
                    `).join('')}
                </div>
            `).join('')}
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeQuizModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Submit Quiz</button>
            </div>
        </form>
    `;

    document.getElementById('quizAttemptForm').addEventListener('submit', async e => {
        e.preventDefault();
        clearInterval(quizTimerInterval);
        const answers = {};
        questions.forEach(q => {
            const checked = document.querySelector(`input[name="q_${q.id}"]:checked`);
            if (checked) answers[String(q.id)] = checked.value;
        });
        const subRes = await fetch('api/quizzes.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'submit', quiz_id: quizId, answers })
        });
        const subData = await subRes.json();
        showToast(subData.message, subData.success ? 'success' : 'error');
        if (subData.success) {
            openQuizRunner(quizId);
            loadQuizzes();
        }
    });

    openModal('takeQuizModal');
}

function closeQuizModal() {
    clearInterval(quizTimerInterval);
    closeModal('takeQuizModal');
}

async function viewQuizAttempts(quizId, title) {
    document.getElementById('attemptsModalTitle').textContent = `Results: ${title}`;
    const container = document.getElementById('quizAttemptsContainer');
    container.innerHTML = `<div class="muted">Loading...</div>`;
    openModal('quizAttemptsModal');

    const res = await fetch(`api/quizzes.php?action=attempts&quiz_id=${quizId}`);
    const data = await res.json();
    const list = data.attempts || [];
    if (list.length === 0) {
        container.innerHTML = `<div class="empty-state"><p>No students have attempted this quiz yet.</p></div>`;
        return;
    }
    container.innerHTML = `
        <table class="data-table">
            <thead><tr><th>Student</th><th>Email</th><th>Score</th><th>Attempted At</th></tr></thead>
            <tbody>
                ${list.map(a => `
                    <tr>
                        <td>${escapeHtml(a.student_name)}</td>
                        <td class="muted">${escapeHtml(a.student_email)}</td>
                        <td><strong>${a.score} / ${a.total_points}</strong></td>
                        <td class="muted">${escapeHtml(a.attempted_at)}</td>
                    </tr>
                `).join('')}
            </tbody>
        </table>
    `;
}

async function deleteQuiz(id) {
    if (!confirm('Delete this quiz and all its questions?')) return;
    const res = await fetch('api/quizzes.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete', quiz_id: id })
    });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) loadQuizzes();
}

document.getElementById('quizSearch')?.addEventListener('input', e => {
    const q = e.target.value.toLowerCase();
    renderQuizzes(allQuizzes.filter(item =>
        item.title.toLowerCase().includes(q) || item.course_code.toLowerCase().includes(q)
    ));
});

/* =========================================================
 * RESULTS PAGE
 * ========================================================= */
async function loadResults() {
    const aBody = document.getElementById('assignmentResultsBody');
    const qBody = document.getElementById('quizResultsBody');
    if (!aBody || !qBody) return;

    const res = await fetch('api/results.php');
    const data = await res.json();
    if (!data.success) return;

    const aList = data.assignment_results || [];
    const qList = data.quiz_results || [];
    const isTeacher = window.LMS_ROLE === 'teacher';

    document.getElementById('statAssignCount').textContent = aList.length;
    document.getElementById('statQuizCount').textContent = qList.length;

    if (qList.length > 0) {
        const avg = qList.reduce((sum, q) => sum + (q.total_points > 0 ? (q.score / q.total_points) * 100 : 0), 0) / qList.length;
        document.getElementById('statQuizAvg').textContent = `${avg.toFixed(1)}%`;
    } else {
        document.getElementById('statQuizAvg').textContent = 'N/A';
    }

    aBody.innerHTML = aList.length === 0
        ? `<tr><td colspan="6" class="muted">No assignment submissions recorded yet.</td></tr>`
        : aList.map(r => `
            <tr>
                ${isTeacher ? `<td>${escapeHtml(r.student_name)}</td>` : ''}
                <td><span class="badge badge-code">${escapeHtml(r.course_code)}</span></td>
                <td>${escapeHtml(r.item_title)}</td>
                <td><span class="badge ${r.status === 'graded' ? 'badge-success' : 'badge-warning'}">${escapeHtml(r.status)}</span></td>
                <td>${r.marks_obtained !== null ? `<strong>${r.marks_obtained} / ${r.max_marks}</strong>` : '<span class="muted">Pending</span>'}</td>
                <td class="muted">${escapeHtml(r.feedback || '—')}</td>
            </tr>
        `).join('');

    qBody.innerHTML = qList.length === 0
        ? `<tr><td colspan="6" class="muted">No quiz attempts recorded yet.</td></tr>`
        : qList.map(r => {
            const pct = r.total_points > 0 ? ((r.score / r.total_points) * 100).toFixed(1) : '0.0';
            return `
                <tr>
                    ${isTeacher ? `<td>${escapeHtml(r.student_name)}</td>` : ''}
                    <td><span class="badge badge-code">${escapeHtml(r.course_code)}</span></td>
                    <td>${escapeHtml(r.item_title)}</td>
                    <td><strong>${r.score} / ${r.total_points}</strong></td>
                    <td><span class="badge badge-success">${pct}%</span></td>
                    <td class="muted">${escapeHtml(r.attempted_at)}</td>
                </tr>
            `;
        }).join('');
}

/* =========================================================
 * PAGE INITIALIZER
 * ========================================================= */
document.addEventListener('DOMContentLoaded', () => {
    switch (window.LMS_PAGE) {
        case 'courses': loadCourses(); break;
        case 'course_detail': loadMaterials(); break;
        case 'assignments': loadAssignments(); break;
        case 'quizzes': loadQuizzes(); break;
        case 'results': loadResults(); break;
    }
});
