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

// Get user data
$student_name = $_SESSION['student_name'];
$email = $_SESSION['email'];
$roll_number = $_SESSION['roll_number'];
$digilocker_id = $_SESSION['digilocker_id'];

// Get quiz attempts
$quiz_attempts_query = "SELECT qa.*, q.title, q.subject FROM quiz_attempts qa
                       JOIN quizzes q ON qa.quiz_id = q.id
                       WHERE qa.student_roll_number = '$roll_number'
                       ORDER BY qa.completed_at DESC LIMIT 5";
$quiz_attempts = $conn->query($quiz_attempts_query);

// Get recommendations
$recommendations_query = "SELECT * FROM recommendations
                         WHERE student_roll_number = '$roll_number'
                         ORDER BY relevance_score DESC, created_at DESC LIMIT 6";
$recommendations = $conn->query($recommendations_query);

// Get certificates count
$certificates_count_query = "SELECT COUNT(*) as count FROM certificates WHERE student_roll_number = '$roll_number'";
$certificates_count = $conn->query($certificates_count_query)->fetch_assoc()['count'];

// Get quiz stats
$quiz_stats_query = "SELECT COUNT(*) as total_quizzes, AVG(score) as avg_score FROM quiz_attempts WHERE student_roll_number = '$roll_number'";
$quiz_stats = $conn->query($quiz_stats_query)->fetch_assoc();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShikshaSetu Dashboard - <?php echo htmlspecialchars($student_name); ?></title>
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

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            color: white;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: #3498db;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .logout-btn {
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

        .logout-btn:hover {
            background: white;
            color: #1e3c72;
        }

        .nav-bar {
            background: #34495e;
            padding: 0;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .nav-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            overflow-x: auto;
        }

        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 1rem;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            min-width: 120px;
            border-right: 1px solid #455a71;
        }

        .nav-item:hover, .nav-item.active {
            background: #2c3e50;
            transform: translateY(-2px);
        }

        .nav-item:last-child {
            border-right: none;
        }

        .nav-icon {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .nav-text {
            font-size: 0.8rem;
            text-align: center;
            line-height: 1.2;
        }

        .main-content {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .welcome-section {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
        }

        .welcome-title {
            font-size: 2.5rem;
            color: #1e3c72;
            margin-bottom: 1rem;
        }

        .welcome-subtitle {
            font-size: 1.1rem;
            color: #666;
            margin-bottom: 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        .main-section {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .section-title {
            font-size: 1.5rem;
            color: #1e3c72;
            margin-bottom: 1rem;
            border-bottom: 2px solid #3498db;
            padding-bottom: 0.5rem;
        }

        .recent-quizzes {
            margin-bottom: 2rem;
        }

        .quiz-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            border: 1px solid #eee;
            border-radius: 8px;
            margin-bottom: 0.5rem;
        }

        .quiz-info h4 {
            margin-bottom: 0.25rem;
            color: #1e3c72;
        }

        .quiz-meta {
            font-size: 0.9rem;
            color: #666;
        }

        .quiz-score {
            font-weight: bold;
            color: #27ae60;
        }

        .recommendations-section {
            margin-bottom: 2rem;
        }

        .recommendation-item {
            display: flex;
            gap: 1rem;
            padding: 1rem;
            border: 1px solid #eee;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
        }

        .recommendation-item:hover {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .recommendation-icon {
            font-size: 2rem;
            color: #3498db;
            min-width: 40px;
        }

        .recommendation-content h4 {
            margin-bottom: 0.25rem;
            color: #1e3c72;
        }

        .recommendation-content p {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 0.5rem;
        }

        .recommendation-meta {
            font-size: 0.8rem;
            color: #999;
        }

        .sidebar {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            height: fit-content;
        }

        .user-profile {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid #eee;
        }

        .profile-avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            margin: 0 auto 1rem auto;
            font-weight: bold;
        }

        .profile-name {
            font-size: 1.2rem;
            font-weight: bold;
            color: #1e3c72;
            margin-bottom: 0.5rem;
        }

        .profile-detail {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 0.25rem;
        }

        .quick-actions {
            margin-bottom: 2rem;
        }

        .action-btn {
            display: block;
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            text-align: center;
            margin-bottom: 0.5rem;
            transition: transform 0.3s ease;
        }

        .action-btn:hover {
            transform: translateY(-2px);
        }

        .progress-section h4 {
            margin-bottom: 1rem;
            color: #1e3c72;
        }

        .progress-item {
            margin-bottom: 1rem;
        }

        .progress-label {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: width 0.3s ease;
        }

        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }

            .header-content {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-content {
                flex-direction: column;
            }

            .nav-item {
                flex-direction: row;
                justify-content: flex-start;
                border-right: none;
                border-bottom: 1px solid #455a71;
            }

            .nav-icon {
                margin-right: 1rem;
                margin-bottom: 0;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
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
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($student_name, 0, 1)); ?></div>
                    <span><?php echo htmlspecialchars($student_name); ?></span>
                </div>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </header>

    <nav class="nav-bar">
        <div class="nav-content">
            <a href="#dashboard" class="nav-item active" onclick="showContent('dashboard', this)">
                <div class="nav-icon">🏠</div>
                <div class="nav-text">Dashboard</div>
            </a>
            <a href="#career-path" class="nav-item" onclick="showContent('career-path', this)">
                <div class="nav-icon">🎯</div>
                <div class="nav-text">Career Path</div>
            </a>
            <a href="#courses" class="nav-item" onclick="showContent('courses', this)">
                <div class="nav-icon">📚</div>
                <div class="nav-text">Courses</div>
            </a>
            <a href="#aptitude" class="nav-item" onclick="showContent('aptitude', this)">
                <div class="nav-icon">🧠</div>
                <div class="nav-text">Aptitude Test</div>
            </a>
            <a href="#resources" class="nav-item" onclick="showContent('resources', this)">
                <div class="nav-icon">📖</div>
                <div class="nav-text">E-Resources</div>
            </a>
            <a href="#videos" class="nav-item" onclick="showContent('videos', this)">
                <div class="nav-icon">🎥</div>
                <div class="nav-text">Video Lectures</div>
            </a>
            <a href="#gamified" class="nav-item" onclick="showContent('gamified', this)">
                <div class="nav-icon">🎮</div>
                <div class="nav-text">Gamified Learning</div>
            </a>
        </div>
    </nav>

    <main class="main-content">
        <div class="welcome-section">
            <h1 class="welcome-title">Welcome back, <?php echo htmlspecialchars($student_name); ?>! 👋</h1>
            <p class="welcome-subtitle">
                Your personalized learning dashboard is ready. Continue your journey towards success with AI-powered recommendations tailored just for you.
            </p>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $quiz_stats['total_quizzes'] ?? 0; ?></div>
                    <div class="stat-label">Quizzes Taken</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo round($quiz_stats['avg_score'] ?? 0, 1); ?>%</div>
                    <div class="stat-label">Average Score</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $certificates_count; ?></div>
                    <div class="stat-label">Certificates</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">24/7</div>
                    <div class="stat-label">AI Support</div>
                </div>
            </div>
        </div>

        <div class="content-grid">
            <div class="main-section">
                <div class="recent-quizzes">
                    <h2 class="section-title">Recent Quiz Attempts</h2>
                    <?php if ($quiz_attempts && $quiz_attempts->num_rows > 0): ?>
                        <?php while($attempt = $quiz_attempts->fetch_assoc()): ?>
                            <div class="quiz-item">
                                <div class="quiz-info">
                                    <h4><?php echo htmlspecialchars($attempt['title']); ?></h4>
                                    <div class="quiz-meta">
                                        <?php echo htmlspecialchars($attempt['subject']); ?> •
                                        <?php echo date('M d, Y', strtotime($attempt['completed_at'])); ?> •
                                        <?php echo $attempt['time_taken']; ?> min
                                    </div>
                                </div>
                                <div class="quiz-score">
                                    <?php echo $attempt['score']; ?>/<?php echo $attempt['total_questions']; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p style="color: #666; text-align: center; padding: 2rem;">No quiz attempts yet. Take your first quiz to get started!</p>
                    <?php endif; ?>
                </div>

                <div class="recommendations-section">
                    <h2 class="section-title">AI-Powered Recommendations</h2>
                    <?php if ($recommendations && $recommendations->num_rows > 0): ?>
                        <?php while($rec = $recommendations->fetch_assoc()): ?>
                            <div class="recommendation-item">
                                <div class="recommendation-icon">
                                    <?php
                                    switch($rec['recommendation_type']) {
                                        case 'course': echo '📚'; break;
                                        case 'resource': echo '📖'; break;
                                        case 'video': echo '🎥'; break;
                                        default: echo '📋';
                                    }
                                    ?>
                                </div>
                                <div class="recommendation-content">
                                    <h4><?php echo htmlspecialchars($rec['title']); ?></h4>
                                    <p><?php echo htmlspecialchars($rec['description']); ?></p>
                                    <div class="recommendation-meta">
                                        Based on: <?php echo htmlspecialchars($rec['based_on']); ?> •
                                        Relevance: <?php echo round($rec['relevance_score'] * 100); ?>%
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p style="color: #666; text-align: center; padding: 2rem;">Complete some quizzes to get personalized recommendations!</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="sidebar">
                <div class="user-profile">
                    <div class="profile-avatar"><?php echo strtoupper(substr($student_name, 0, 1)); ?></div>
                    <div class="profile-name"><?php echo htmlspecialchars($student_name); ?></div>
                    <div class="profile-detail">Roll: <?php echo htmlspecialchars($roll_number); ?></div>
                    <div class="profile-detail">Email: <?php echo htmlspecialchars($email); ?></div>
                    <div class="profile-detail">DigiLocker: <?php echo htmlspecialchars($digilocker_id); ?></div>
                </div>

                <div class="quick-actions">
                    <h4>Quick Actions</h4>
                    <a href="quiz.php" class="action-btn">🧠 Take Quiz</a>
                    <a href="certificate_fetch.php" class="action-btn">📜 Sync Certificates</a>
                    <a href="#recommendations" onclick="showContent('recommendations', document.querySelector('.nav-item'))" class="action-btn">🤖 Get Recommendations</a>
                </div>

                <div class="progress-section">
                    <h4>Learning Progress</h4>
                    <div class="progress-item">
                        <div class="progress-label">
                            <span>Mathematics</span>
                            <span>75%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 75%"></div>
                        </div>
                    </div>
                    <div class="progress-item">
                        <div class="progress-label">
                            <span>Science</span>
                            <span>60%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 60%"></div>
                        </div>
                    </div>
                    <div class="progress-item">
                        <div class="progress-label">
                            <span>English</span>
                            <span>85%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 85%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Navigation functionality
        function showContent(section, element) {
            // Remove active class from all nav items
            document.querySelectorAll('.nav-item').forEach(item => {
                item.classList.remove('active');
            });

            // Add active class to clicked item
            element.classList.add('active');

            // Navigate to different sections
            switch(section) {
                case 'dashboard':
                    // Already showing dashboard
                    break;
                case 'career':
                    window.location.href = 'career_path.php';
                    break;
                case 'courses':
                    window.location.href = 'courses.php';
                    break;
                case 'resources':
                    window.location.href = 'resources.php';
                    break;
                case 'certificates':
                    window.location.href = 'certificate_fetch.php';
                    break;
                default:
                    alert('This section is under development. Stay tuned!');
            }
        }

        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function() {
            showContent('dashboard', document.querySelector('.nav-item.active'));
        });
    </script>
</body>
</html>
