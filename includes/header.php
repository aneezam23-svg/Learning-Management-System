<?php
require_once __DIR__ . '/auth_check.php';
$user = currentUser();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'LMS Platform') ?> — Learning Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app-body">
    <div class="app-shell">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-brand">
                <div class="brand-logo">LMS</div>
                <div>
                    <div class="brand-title">EduFlow LMS</div>
                    <div class="brand-sub"><?= ucfirst(htmlspecialchars($user['role'] ?? 'guest')) ?> Portal</div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                    <span>Dashboard</span>
                </a>
                <a href="courses.php" class="nav-link <?= in_array($currentPage, ['courses.php', 'course_detail.php'], true) ? 'active' : '' ?>">
                    <span>Courses &amp; Materials</span>
                </a>
                <a href="assignments.php" class="nav-link <?= $currentPage === 'assignments.php' ? 'active' : '' ?>">
                    <span>Assignments</span>
                </a>
                <a href="quizzes.php" class="nav-link <?= $currentPage === 'quizzes.php' ? 'active' : '' ?>">
                    <span>Quizzes</span>
                </a>
                <a href="results.php" class="nav-link <?= $currentPage === 'results.php' ? 'active' : '' ?>">
                    <span>Results &amp; Grades</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="user-chip">
                    <div class="user-avatar"><?= strtoupper(substr($user['full_name'] ?? 'U', 0, 1)) ?></div>
                    <div class="user-meta">
                        <div class="user-name"><?= htmlspecialchars($user['full_name'] ?? '') ?></div>
                        <div class="user-role badge <?= ($user['role'] ?? '') === 'teacher' ? 'badge-teacher' : 'badge-student' ?>">
                            <?= ucfirst(htmlspecialchars($user['role'] ?? '')) ?>
                        </div>
                    </div>
                </div>
                <a href="logout.php" class="btn btn-outline btn-sm btn-block" style="margin-top: 12px;">Sign Out</a>
            </div>
        </aside>

        <div class="main-wrapper">
            <header class="topbar">
                <button class="icon-btn mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle Menu">&#9776;</button>
                <h1 class="page-heading"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h1>
                <div class="topbar-right">
                    <span class="muted hide-sm"><?= htmlspecialchars($user['email'] ?? '') ?></span>
                </div>
            </header>

            <main class="main-content">
                <div id="toastContainer" class="toast-container"></div>
