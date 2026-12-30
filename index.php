<?php
require_once __DIR__ . '/includes/auth_check.php';
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — Learning Management System (LMS)</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <meta name="google-site-verification" content="dRGsueU32ar2Adg3AcCt8jq_9E2yRIap3mZKQySYq3Y" />
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-hero">
            <div class="brand-logo lg">LMS</div>
            <h1>EduFlow Learning Management System</h1>
            <p class="hero-desc">
                An organized digital platform for students and teachers to manage courses, study materials,
                assignments, interactive quizzes, and academic results in one place.
            </p>
            <div class="feature-pills">
                <span>Courses &amp; Materials</span>
                <span>Assignments &amp; Grading</span>
                <span>Auto-Graded Quizzes</span>
                <span>Gradebook</span>
            </div>
            <div class="demo-box">
                <div class="demo-title">Demo Accounts (after running <code>setup.php</code>)</div>
                <div class="demo-actions">
                    <button type="button" class="btn btn-outline btn-sm" onclick="fillDemo('teacher@lms.edu', 'teacher123')">
                        Fill Teacher Demo
                    </button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="fillDemo('student@lms.edu', 'student123')">
                        Fill Student Demo
                    </button>
                </div>
            </div>
        </div>

        <div class="auth-card">
            <div class="auth-tabs">
                <button type="button" class="auth-tab active" data-tab="loginForm">Sign In</button>
                <button type="button" class="auth-tab" data-tab="registerForm">Create Account</button>
            </div>

            <div id="authAlert"></div>

            <!-- Login Form -->
            <form id="loginForm" class="auth-form active">
                <div class="form-group">
                    <label for="loginEmail">Email Address</label>
                    <input type="email" id="loginEmail" name="email" placeholder="you@lms.edu" required>
                </div>
                <div class="form-group">
                    <label for="loginPassword">Password</label>
                    <input type="password" id="loginPassword" name="password" placeholder="Enter your password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Sign In</button>
            </form>

            <!-- Register Form -->
            <form id="registerForm" class="auth-form">
                <div class="form-group">
                    <label for="regName">Full Name</label>
                    <input type="text" id="regName" name="full_name" placeholder="e.g. Jordan Smith" required>
                </div>
                <div class="form-group">
                    <label for="regEmail">Email Address</label>
                    <input type="email" id="regEmail" name="email" placeholder="you@lms.edu" required>
                </div>
                <div class="form-group">
                    <label for="regRole">I am a</label>
                    <select id="regRole" name="role" required>
                        <option value="student">Student</option>
                        <option value="teacher">Teacher</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="regPassword">Password (min 6 characters)</label>
                    <input type="password" id="regPassword" name="password" minlength="6" placeholder="Create a password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Create Account</button>
            </form>

            <div class="auth-footer-note">
                First time running locally? <a href="setup.php">Initialize MySQL Database</a>
            </div>
        </div>
    </div>

    <script>
        function fillDemo(email, pass) {
            document.querySelector('[data-tab="loginForm"]').click();
            document.getElementById('loginEmail').value = email;
            document.getElementById('loginPassword').value = pass;
        }

        document.querySelectorAll('.auth-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.auth-form').forEach(f => f.classList.remove('active'));
                tab.classList.add('active');
                document.getElementById(tab.dataset.tab).classList.add('active');
                document.getElementById('authAlert').innerHTML = '';
            });
        });

        async function handleAuthSubmit(form, action) {
            const alertBox = document.getElementById('authAlert');
            alertBox.innerHTML = '';
            const payload = Object.fromEntries(new FormData(form).entries());
            payload.action = action;

            try {
                const res = await fetch('api/auth.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    window.location.href = data.redirect || 'dashboard.php';
                } else {
                    alertBox.innerHTML = `<div class="alert alert-error">${data.message || 'Authentication failed.'}</div>`;
                }
            } catch (err) {
                alertBox.innerHTML = `<div class="alert alert-error">Network error. Ensure Apache &amp; MySQL are running.</div>`;
            }
        }

        document.getElementById('loginForm').addEventListener('submit', e => {
            e.preventDefault();
            handleAuthSubmit(e.target, 'login');
        });
        document.getElementById('registerForm').addEventListener('submit', e => {
            e.preventDefault();
            handleAuthSubmit(e.target, 'register');
        });
    </script>
</body>
</html>
