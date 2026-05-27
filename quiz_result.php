<?php
session_start();

// Check for remember me cookie
if (!isset($_SESSION['student_name']) && isset($_COOKIE['remember_token'])) {
    // In a real app, you'd validate the token against the database
    // For now, we'll just redirect to login
    header("Location: login.php");
    exit();
}

// Check if user is logged in
if (!isset($_SESSION['student_name'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$conn = new mysqli("127.0.0.1", "root", "linnubinnu", "miniproject");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$attempt_id = isset($_GET['attempt_id']) ? (int)$_GET['attempt_id'] : 0;

// Get quiz attempt details
$attempt_query = "SELECT qa.*, q.title, q.subject, q.total_questions
                 FROM quiz_attempts qa
                 JOIN quizzes q ON qa.quiz_id = q.id
                 WHERE qa.id = $attempt_id AND qa.student_roll_number = '{$_SESSION['roll_number']}'";
$attempt_result = $conn->query($attempt_query);
$attempt = $attempt_result->fetch_assoc();

if (!$attempt) {
    die("Quiz attempt not found");
}

$percentage = round(($attempt['score'] / $attempt['total_questions']) * 100, 1);

// Get performance message
if ($percentage >= 90) {
    $performance = "Outstanding! 🎉";
    $message = "Excellent work! You have demonstrated exceptional knowledge in " . $attempt['subject'] . ".";
    $color = "#27ae60";
} elseif ($percentage >= 80) {
    $performance = "Very Good! 👍";
    $message = "Great job! You have a strong understanding of " . $attempt['subject'] . ".";
    $color = "#2ecc71";
} elseif ($percentage >= 70) {
    $performance = "Good! 👌";
    $message = "Well done! You have good knowledge of " . $attempt['subject'] . ". Keep practicing!";
    $color = "#3498db";
} elseif ($percentage >= 60) {
    $performance = "Fair 😊";
    $message = "Not bad! You have basic knowledge of " . $attempt['subject'] . ". Consider reviewing the topics.";
    $color = "#f39c12";
} else {
    $performance = "Needs Improvement 📚";
    $message = "Don't worry! " . $attempt['subject'] . " can be challenging. Focus on the fundamentals and try again.";
    $color = "#e74c3c";
}

$conn->close();

// Auto-generate recommendations based on quiz performance
function generateRecommendations($roll_number, $percentage, $subject, $conn) {
    $recommendations = [];

    // Course recommendations based on performance
    if ($percentage >= 80) {
        $recommendations[] = [
            'type' => 'course',
            'title' => 'Advanced ' . $subject . ' Course',
            'description' => 'Take your ' . $subject . ' skills to the next level with advanced concepts and applications.',
            'url' => 'https://www.coursera.org/browse/' . strtolower($subject),
            'relevance' => 0.9,
            'based_on' => $subject . ' quiz score: ' . $percentage . '%'
        ];
    } elseif ($percentage >= 60) {
        $recommendations[] = [
            'type' => 'course',
            'title' => $subject . ' Fundamentals Refresher',
            'description' => 'Strengthen your foundation in ' . $subject . ' with targeted practice and review.',
            'url' => 'https://www.khanacademy.org/search?page_search_query=' . strtolower($subject),
            'relevance' => 0.8,
            'based_on' => $subject . ' quiz score: ' . $percentage . '%'
        ];
    } else {
        $recommendations[] = [
            'type' => 'course',
            'title' => 'Basic ' . $subject . ' Concepts',
            'description' => 'Build strong fundamentals in ' . $subject . ' from the ground up.',
            'url' => 'https://www.edx.org/learn/' . strtolower($subject),
            'relevance' => 0.7,
            'based_on' => $subject . ' quiz score: ' . $percentage . '%'
        ];
    }

    // Resource recommendations
    $recommendations[] = [
        'type' => 'resource',
        'title' => $subject . ' Practice Problems',
        'description' => 'Additional practice materials and exercises for ' . $subject . ' mastery.',
        'url' => 'https://www.khanacademy.org/math',
        'relevance' => 0.75,
        'based_on' => $subject . ' quiz performance'
    ];

    // Video recommendations
    $recommendations[] = [
        'type' => 'video',
        'title' => $subject . ' Tutorial Series',
        'description' => 'Comprehensive video tutorials covering ' . $subject . ' topics.',
        'url' => 'https://www.youtube.com/results?search_query=' . strtolower($subject) . '+tutorial',
        'relevance' => 0.7,
        'based_on' => $subject . ' learning needs'
    ];

    // Insert recommendations into database
    foreach ($recommendations as $rec) {
        $check_rec = "SELECT id FROM recommendations WHERE student_roll_number = '$roll_number' AND title = '{$rec['title']}'";
        $result = $conn->query($check_rec);

        if ($result->num_rows == 0) {
            $insert_rec = "INSERT INTO recommendations (student_roll_number, recommendation_type, title, description, url, relevance_score, based_on)
                          VALUES ('$roll_number', '{$rec['type']}', '{$rec['title']}', '{$rec['description']}', '{$rec['url']}', {$rec['relevance']}, '{$rec['based_on']}')";
            $conn->query($insert_rec);
        }
    }

    return $recommendations;
}

// Generate and store recommendations
$recommendations = generateRecommendations($_SESSION['roll_number'], $percentage, $attempt['subject'], $conn);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Results - ShikshaSetu</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }

        .header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 2rem;
        }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logo {
            width: 60px;
            height: 60px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #1e3c72;
            font-weight: bold;
        }

        .logo-text h1 {
            font-size: 1.8rem;
            margin-bottom: 0.2rem;
        }

        .tagline {
            font-size: 0.9rem;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .header-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .back-btn {
            padding: 0.5rem 1rem;
            border: 2px solid white;
            background: transparent;
            color: white;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .back-btn:hover {
            background: white;
            color: #1e3c72;
        }

        .main-content {
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .results-container {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
        }

        .results-header {
            margin-bottom: 2rem;
        }

        .quiz-title {
            font-size: 1.5rem;
            color: #1e3c72;
            margin-bottom: 0.5rem;
        }

        .performance-badge {
            display: inline-block;
            padding: 1rem 2rem;
            border-radius: 50px;
            font-size: 1.2rem;
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .score-circle {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin: 2rem auto;
            font-size: 2rem;
            font-weight: bold;
            position: relative;
        }

        .score-circle::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: conic-gradient(#3498db 0% <?php echo $percentage; ?>%, #e0e0e0 <?php echo $percentage; ?>% 100%);
            mask: radial-gradient(circle at center, transparent 60%, black 61%);
            -webkit-mask: radial-gradient(circle at center, transparent 60%, black 61%);
        }

        .score-number {
            font-size: 3rem;
            z-index: 1;
        }

        .score-label {
            font-size: 1rem;
            margin-top: 0.5rem;
            z-index: 1;
        }

        .results-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin: 2rem 0;
        }

        .detail-card {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
        }

        .detail-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #1e3c72;
        }

        .detail-label {
            font-size: 0.9rem;
            color: #666;
            margin-top: 0.25rem;
        }

        .message {
            background: #f0f8ff;
            border-left: 4px solid #3498db;
            padding: 1.5rem;
            border-radius: 8px;
            margin: 2rem 0;
            text-align: left;
        }

        .message h3 {
            color: #1e3c72;
            margin-bottom: 0.5rem;
        }

        .message p {
            color: #555;
            line-height: 1.6;
        }

        .recommendations {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 1.5rem;
            border-radius: 8px;
            margin: 2rem 0;
            text-align: left;
        }

        .recommendations h3 {
            color: #856404;
            margin-bottom: 0.5rem;
        }

        .recommendations ul {
            color: #856404;
            padding-left: 1.5rem;
        }

        .recommendations li {
            margin-bottom: 0.5rem;
        }

        .actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .action-btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            transition: transform 0.3s ease;
        }

        .primary-btn {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
        }

        .secondary-btn {
            background: #6c757d;
            color: white;
        }

        .action-btn:hover {
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 0 1rem;
            }

            .results-container {
                padding: 1rem;
            }

            .score-circle {
                width: 150px;
                height: 150px;
                font-size: 1.5rem;
            }

            .score-number {
                font-size: 2rem;
            }

            .actions {
                flex-direction: column;
                align-items: center;
            }

            .action-btn {
                width: 100%;
                max-width: 300px;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-content">
            <div class="logo-section">
                <div class="logo">🎓</div>
                <div class="logo-text">
                    <h1>ShikshaSetu</h1>
                    <p class="tagline">Your Path to Success</p>
                </div>
            </div>
            <div class="header-actions">
                <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
            </div>
        </div>
    </header>

    <main class="main-content">
        <div class="results-container">
            <div class="results-header">
                <h1>Quiz Results</h1>
                <div class="quiz-title"><?php echo htmlspecialchars($attempt['title']); ?></div>
                <div class="performance-badge" style="background-color: <?php echo $color; ?>; color: white;">
                    <?php echo $performance; ?>
                </div>
            </div>

            <div class="score-circle" style="background: linear-gradient(135deg, <?php echo $color; ?>22 0%, <?php echo $color; ?>44 100%);">
                <div class="score-number"><?php echo $percentage; ?>%</div>
                <div class="score-label">Score</div>
            </div>

            <div class="results-details">
                <div class="detail-card">
                    <div class="detail-value"><?php echo $attempt['score']; ?>/<?php echo $attempt['total_questions']; ?></div>
                    <div class="detail-label">Correct Answers</div>
                </div>
                <div class="detail-card">
                    <div class="detail-value"><?php echo $attempt['total_questions'] - $attempt['score']; ?></div>
                    <div class="detail-label">Incorrect Answers</div>
                </div>
                <div class="detail-card">
                    <div class="detail-value"><?php echo $attempt['time_taken']; ?> min</div>
                    <div class="detail-label">Time Taken</div>
                </div>
                <div class="detail-card">
                    <div class="detail-value"><?php echo date('M d, Y', strtotime($attempt['completed_at'])); ?></div>
                    <div class="detail-label">Completed On</div>
                </div>
            </div>

            <div class="message">
                <h3><?php echo $performance; ?></h3>
                <p><?php echo $message; ?></p>
            </div>

            <div class="recommendations">
                <h3>🤖 AI Recommendations</h3>
                <p>Based on your performance, here are some personalized recommendations:</p>
                <ul>
                    <?php if ($percentage >= 80): ?>
                        <li>Consider taking advanced courses in <?php echo htmlspecialchars($attempt['subject']); ?></li>
                        <li>Explore research opportunities or competitive exams</li>
                        <li>Mentor fellow students in <?php echo htmlspecialchars($attempt['subject']); ?></li>
                    <?php elseif ($percentage >= 60): ?>
                        <li>Practice more problems in <?php echo htmlspecialchars($attempt['subject']); ?> to strengthen your understanding</li>
                        <li>Review fundamental concepts and take practice quizzes</li>
                        <li>Consider joining study groups for peer learning</li>
                    <?php else: ?>
                        <li>Focus on building strong fundamentals in <?php echo htmlspecialchars($attempt['subject']); ?></li>
                        <li>Start with basic tutorials and gradually move to complex topics</li>
                        <li>Seek additional help through video lectures or online resources</li>
                    <?php endif; ?>
                </ul>
                <p style="margin-top: 1rem; font-size: 0.9rem; color: #666;">
                    <strong>Auto-generated recommendations:</strong> <?php echo count($recommendations); ?> personalized suggestions have been added to your dashboard.
                </p>
            </div>

            <div class="actions">
                <a href="dashboard.php" class="action-btn primary-btn">View Dashboard</a>
                <a href="courses.php" class="action-btn primary-btn" style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);">View Recommended Courses</a>
                <a href="quiz.php?id=<?php echo $attempt['quiz_id']; ?>" class="action-btn secondary-btn">Retake Quiz</a>
                <a href="quiz.php" class="action-btn secondary-btn">Take Another Quiz</a>
            </div>
        </div>
    </main>
</body>
</html>
