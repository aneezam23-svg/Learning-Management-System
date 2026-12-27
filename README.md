# Learning Management System (LMS)

A web-based Learning Management System built with **HTML5, CSS3, JavaScript, PHP 8+, and MySQL**.

## Features
- **Role-Based Authentication**: Register and sign in as a **Student** or **Teacher** with secure `password_hash()` authentication and PHP sessions.
- **Courses & Study Materials**:
  - Teachers can create/delete courses and upload study materials (files or external links).
  - Students can browse the course catalog, enroll/unenroll, and download or open study materials.
- **Assignments & Grading**:
  - Teachers can publish assignments with due dates and max marks, inspect student submissions, and enter marks + feedback.
  - Students can submit written responses and file attachments, and view their grades/feedback.
- **Interactive Quizzes**:
  - Teachers can build multi-question multiple-choice quizzes with time limits and point values, and view student scores.
  - Students can take timed quizzes with automatic grading and instant answer review.
- **Results & Gradebook**:
  - Consolidated assignment and quiz results for both students and teachers.

## Local Setup (XAMPP on Windows)
1. Copy the `lms` folder into `C:\xampp\htdocs\lms` (or point Apache/PHP built-in server to this directory).
2. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
3. Initialize the database using either method:
   - **Option A (One-click):** Visit `http://localhost/lms/setup.php` in your browser. This creates `lms_db`, all 9 tables, and seeds demo accounts.
   - **Option B (phpMyAdmin):** Open `http://localhost/phpmyadmin`, create/import `database.sql`.
4. Open `http://localhost/lms/index.php` in your browser.

### Demo Credentials (created by `setup.php`)
- **Teacher:** `teacher@lms.edu` / `teacher123`
- **Student:** `student@lms.edu` / `student123`

## Database Configuration
Edit `config/db.php` if your MySQL host, username, or password differs from the XAMPP defaults (`127.0.0.1`, `root`, empty password).
