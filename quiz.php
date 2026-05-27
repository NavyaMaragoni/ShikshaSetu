<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['student_name'])) {
    header("Location: login.php");
    exit();
}

// Redirect to career quiz instead of subject-specific quiz
header("Location: career_quiz.php");
exit();

