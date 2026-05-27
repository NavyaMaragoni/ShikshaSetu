<?php
session_start();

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

$roll_number = $_SESSION['roll_number'];
$selected_course = isset($_GET['course']) ? $_GET['course'] : null;

// Get quiz performance for career analysis
$quiz_performance = $conn->query("SELECT q.subject, AVG(qa.score/qa.total_questions)*100 as avg_score
                                 FROM quiz_attempts qa
                                 JOIN quizzes q ON qa.quiz_id = q.id
                                 WHERE qa.student_roll_number = '$roll_number'
                                 GROUP BY q.subject");

$subject_scores = [];
while ($row = $quiz_performance->fetch_assoc()) {
    $subject_scores[$row['subject']] = $row['avg_score'];
}

// Get certificates
$certificates = $conn->query("SELECT * FROM certificates WHERE student_roll_number = '$roll_number'");

// Analyze for career recommendations
$career_paths = [];

$has_math_cert = false;
$has_science_cert = false;
$has_english_cert = false;

while ($cert = $certificates->fetch_assoc()) {
    if (strpos(strtolower($cert['certificate_name']), 'math') !== false) {
        $has_math_cert = true;
    }
    if (strpos(strtolower($cert['certificate_name']), 'science') !== false) {
        $has_science_cert = true;
    }
    if (strpos(strtolower($cert['certificate_name']), 'english') !== false) {
        $has_english_cert = true;
    }
}

// Define course-to-career mappings
$course_career_map = [
    'Computer Science' => [
        'title' => 'Technology & Software Development',
        'icon' => '💻',
        'description' => 'Perfect match for your Computer Science interests. Build cutting-edge software and digital solutions.',
        'paths' => ['Software Engineer', 'Full Stack Developer', 'Data Scientist', 'AI/ML Engineer'],
        'skills' => ['Programming', 'Problem Solving', 'System Design', 'Innovation'],
        'salary_range' => '₹8-25 LPA',
        'growth' => 'Very High',
        'relevance' => 98
    ],
    'Mathematics Fundamentals' => [
        'title' => 'Mathematics & Analytics',
        'icon' => '📐',
        'description' => 'Your mathematics foundation opens doors to analytical and research-oriented careers.',
        'paths' => ['Data Analyst', 'Financial Analyst', 'Research Scientist', 'Actuary'],
        'skills' => ['Mathematical Modeling', 'Data Analysis', 'Statistical Methods', 'Critical Thinking'],
        'salary_range' => '₹6-18 LPA',
        'growth' => 'High',
        'relevance' => 95
    ],
    'Basic Science Concepts' => [
        'title' => 'Scientific Research & Development',
        'icon' => '🔬',
        'description' => 'Strong science foundation leads to exciting research and development opportunities.',
        'paths' => ['Research Scientist', 'Lab Technician', 'Quality Control Analyst', 'Environmental Consultant'],
        'skills' => ['Research Methodology', 'Data Collection', 'Scientific Analysis', 'Technical Writing'],
        'salary_range' => '₹4-15 LPA',
        'growth' => 'High',
        'relevance' => 92
    ],
    'English Language Skills' => [
        'title' => 'Communication & Content Creation',
        'icon' => '📝',
        'description' => 'Excellent communication skills are highly valued in content creation and media industries.',
        'paths' => ['Content Writer', 'Technical Writer', 'Editor', 'Communications Specialist'],
        'skills' => ['Writing', 'Editing', 'Communication', 'Content Strategy'],
        'salary_range' => '₹3-12 LPA',
        'growth' => 'Medium-High',
        'relevance' => 90
    ],
    'Introduction to Computer Science' => [
        'title' => 'Technology & Digital Innovation',
        'icon' => '🚀',
        'description' => 'Entry point to the exciting world of technology and digital transformation.',
        'paths' => ['Junior Developer', 'IT Support Specialist', 'Digital Marketing Assistant', 'Tech Consultant'],
        'skills' => ['Basic Programming', 'Digital Literacy', 'Problem Solving', 'Adaptability'],
        'salary_range' => '₹3-10 LPA',
        'growth' => 'High',
        'relevance' => 88
    ],
    'Business Communication' => [
        'title' => 'Business & Professional Services',
        'icon' => '💼',
        'description' => 'Strong business communication skills are essential for corporate success.',
        'paths' => ['Business Analyst', 'Corporate Communications', 'HR Coordinator', 'Sales Representative'],
        'skills' => ['Business Writing', 'Presentation Skills', 'Interpersonal Communication', 'Professional Etiquette'],
        'salary_range' => '₹4-14 LPA',
        'growth' => 'Medium-High',
        'relevance' => 85
    ]
];

// If a specific course is selected, show related career paths
if ($selected_course && isset($course_career_map[$selected_course])) {
    $career_paths[] = $course_career_map[$selected_course];
} else {
    // Generate career recommendations based on performance (original logic)
    if (($subject_scores['Mathematics'] ?? 0) >= 80 && $has_math_cert) {
        $career_paths[] = [
            'title' => 'Engineering & Technology',
            'icon' => '⚙️',
            'description' => 'Your strong mathematics background and academic performance make engineering an excellent career choice.',
            'paths' => ['Computer Science Engineer', 'Mechanical Engineer', 'Civil Engineer', 'Electrical Engineer'],
            'skills' => ['Problem Solving', 'Analytical Thinking', 'Technical Design', 'Project Management'],
            'salary_range' => '₹6-15 LPA',
            'growth' => 'High',
            'relevance' => 95
        ];
    }

    if (($subject_scores['Science'] ?? 0) >= 75 && $has_science_cert) {
        $career_paths[] = [
            'title' => 'Medical & Healthcare',
            'icon' => '🏥',
            'description' => 'Your science aptitude and certificates align perfectly with healthcare professions.',
            'paths' => ['Doctor (MBBS)', 'Pharmacist', 'Biotechnologist', 'Medical Researcher'],
            'skills' => ['Scientific Knowledge', 'Research Skills', 'Patient Care', 'Medical Ethics'],
            'salary_range' => '₹5-20 LPA',
            'growth' => 'Very High',
            'relevance' => 90
        ];
    }

    if (($subject_scores['English'] ?? 0) >= 70 && $has_english_cert) {
        $career_paths[] = [
            'title' => 'Business & Communication',
            'icon' => '💼',
            'description' => 'Strong communication skills open doors to business and media careers.',
            'paths' => ['Business Analyst', 'Content Writer', 'Marketing Manager', 'Public Relations'],
            'skills' => ['Communication', 'Marketing', 'Content Creation', 'Business Strategy'],
            'salary_range' => '₹4-12 LPA',
            'growth' => 'High',
            'relevance' => 85
        ];
    }

    // Default career paths
    if (empty($career_paths)) {
        $career_paths = [
            [
                'title' => 'General Career Development',
                'icon' => '🎯',
                'description' => 'Build a strong foundation across multiple disciplines for diverse career opportunities.',
                'paths' => ['Business Administration', 'Teaching', 'Content Creation', 'Administrative Roles'],
                'skills' => ['Communication', 'Organization', 'Problem Solving', 'Adaptability'],
                'salary_range' => '₹3-8 LPA',
                'growth' => 'Medium',
                'relevance' => 70
            ]
        ];
    }
}

$conn->close();

// Get gamification data
$gamification_conn = new mysqli("127.0.0.1", "root", "linnubinnu", "miniproject");
$gamification_query = "SELECT points, badges FROM gamification WHERE student_roll_number = '$roll_number'";
$gamification_result = $gamification_conn->query($gamification_query);
$gamification_data = $gamification_result->fetch_assoc();
$points = $gamification_data['points'] ?? 0;
$badges = json_decode($gamification_data['badges'] ?? '[]', true);
$gamification_conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Career Path - ShikshaSetu</title>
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

        .page-title {
            text-align: center;
            margin-bottom: 2rem;
        }

        .page-title h1 {
            font-size: 2.5rem;
            color: #1e3c72;
            margin-bottom: 1rem;
        }

        .page-title p {
            font-size: 1.1rem;
            color: #666;
            max-width: 800px;
            margin: 0 auto;
        }

        .career-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .career-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .career-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            border-color: #3498db;
        }

        .career-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .career-icon {
            font-size: 3rem;
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            color: white;
        }

        .career-title {
            font-size: 1.5rem;
            color: #1e3c72;
            font-weight: bold;
        }

        .career-description {
            color: #555;
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .career-details {
            margin-bottom: 1.5rem;
        }

        .career-detail-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }

        .career-detail-item:last-child {
            border-bottom: none;
        }

        .detail-label {
            font-weight: bold;
            color: #1e3c72;
        }

        .detail-value {
            color: #666;
        }

        .relevance-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            color: white;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .career-paths-list {
            margin-bottom: 1rem;
        }

        .career-paths-list h4 {
            color: #1e3c72;
            margin-bottom: 0.5rem;
            font-size: 1rem;
        }

        .path-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .path-tag {
            background: #f0f8ff;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            color: #1e3c72;
            border: 1px solid #3498db;
        }

        .skills-section h4 {
            color: #1e3c72;
            margin-bottom: 0.5rem;
            font-size: 1rem;
        }

        .skills-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .skill-tag {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
        }

        .action-btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: transform 0.3s ease;
            margin-top: 1rem;
        }

        .action-btn:hover {
            transform: translateY(-2px);
        }

        .gamification-section {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            text-align: center;
        }

        .points-display {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .badges-container {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .badge {
            background: rgba(255,255,255,0.2);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            border: 2px solid white;
        }

        .progress-tracker {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .career-map-container {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .career-map {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
            max-width: 800px;
            margin: 0 auto;
        }

        .map-level {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
        }

        .level-title {
            font-size: 1.2rem;
            color: #1e3c72;
            font-weight: bold;
            margin-bottom: 1rem;
            text-align: center;
        }

        .map-node {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            animation: fadeInUp 0.6s ease-out forwards;
            opacity: 0;
            transform: translateY(20px);
        }

        .map-node:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }

        .foundation-node {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .intermediate-node {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .career-node {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            margin: 0.5rem;
        }

        .leadership-node {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        }

        .node-icon {
            font-size: 2rem;
            min-width: 50px;
            text-align: center;
        }

        .node-content h4 {
            margin: 0 0 0.5rem 0;
            font-size: 1.1rem;
            font-weight: bold;
        }

        .node-content p {
            margin: 0;
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .map-nodes {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 1rem;
            width: 100%;
        }

        .map-connector {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin: 1rem 0;
        }

        .connector-line {
            width: 3px;
            height: 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 2px;
        }

        .connector-arrow {
            font-size: 1.5rem;
            color: #667eea;
            margin-top: 0.5rem;
        }

        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .progress-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .progress-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .progress-completed {
            background: #27ae60;
            color: white;
        }

        .progress-pending {
            background: #e0e0e0;
            color: #666;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 0 1rem;
            }

            .career-grid {
                grid-template-columns: 1fr;
            }

            .career-header {
                flex-direction: column;
                text-align: center;
            }

            .page-title h1 {
                font-size: 2rem;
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

    <!-- Navigation Bar -->
    <nav class="nav-bar">
        <div class="nav-content">
            <a href="dashboard.php" class="nav-item">
                <div class="nav-icon">🏠</div>
                <div class="nav-text">Dashboard</div>
            </a>
            <a href="career_path.php" class="nav-item active">
                <div class="nav-icon">🎯</div>
                <div class="nav-text">Career Path</div>
            </a>
            <a href="courses.php" class="nav-item">
                <div class="nav-icon">📚</div>
                <div class="nav-text">Courses</div>
            </a>
            <a href="career_quiz.php" class="nav-item">
                <div class="nav-icon">🧠</div>
                <div class="nav-text">Aptitude Test</div>
            </a>
            <a href="resources.php" class="nav-item">
                <div class="nav-icon">📖</div>
                <div class="nav-text">E-Resources</div>
            </a>
            <a href="certificate_fetch.php" class="nav-item">
                <div class="nav-icon">📜</div>
                <div class="nav-text">Certificates</div>
            </a>
            <a href="logout.php" class="nav-item">
                <div class="nav-icon">🚪</div>
                <div class="nav-text">Logout</div>
            </a>
        </div>
    </nav>

    <main class="main-content">
        <!-- Gamification Section -->
        <div class="gamification-section">
            <div class="points-display">🏆 <?php echo $points; ?> Points</div>
            <div class="badges-container">
                <?php foreach ($badges as $badge): ?>
                    <span class="badge">🏅 <?php echo htmlspecialchars($badge); ?></span>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Progress Tracker -->
        <div class="progress-tracker">
            <h2 style="text-align: center; margin-bottom: 2rem; color: #1e3c72;">Your Learning Journey</h2>
            <div class="progress-item">
                <div class="progress-icon progress-completed">✅</div>
                <div>
                    <h4 style="margin: 0; color: #1e3c72;">Career Assessment Completed</h4>
                    <p style="margin: 0.5rem 0; color: #666;">You've taken the career aptitude quiz and discovered your strengths</p>
                </div>
            </div>
            <div class="progress-item">
                <div class="progress-icon <?php echo $points >= 100 ? 'progress-completed' : 'progress-pending'; ?>">
                    <?php echo $points >= 100 ? '🎯' : '⏳'; ?>
                </div>
                <div>
                    <h4 style="margin: 0; color: #1e3c72;">Explore Career Paths</h4>
                    <p style="margin: 0.5rem 0; color: #666;">Review your personalized career recommendations below</p>
                </div>
            </div>
            <div class="progress-item">
                <div class="progress-icon progress-pending">🎬</div>
                <div>
                    <h4 style="margin: 0; color: #1e3c72;">Watch Recommended Videos</h4>
                    <p style="margin: 0.5rem 0; color: #666;">Access video content tailored to your career interests</p>
                </div>
            </div>
            <div class="progress-item">
                <div class="progress-icon progress-pending">📚</div>
                <div>
                    <h4 style="margin: 0; color: #1e3c72;">Complete Courses</h4>
                    <p style="margin: 0.5rem 0; color: #666;">Enroll in recommended courses to build your skills</p>
                </div>
            </div>
        </div>

        <div class="page-title">
            <h1>🎯 Career Path Recommendations</h1>
            <p>
                <?php if ($selected_course): ?>
                    Discover career opportunities related to <strong><?php echo htmlspecialchars($selected_course); ?></strong>
                <?php else: ?>
                    Discover career opportunities tailored to your academic performance, certificates, and interests.
                <?php endif; ?>
            </p>
        </div>

        <!-- Career Map Visualization -->
        <?php if ($selected_course && isset($course_career_map[$selected_course])): ?>
            <div class="career-map-container">
                <h2 style="text-align: center; margin-bottom: 2rem; color: #1e3c72;">🎯 Career Progression Map</h2>
                <div class="career-map">
                    <!-- Foundation Level -->
                    <div class="map-level">
                        <h3 class="level-title">Foundation</h3>
                        <div class="map-node foundation-node">
                            <div class="node-icon">📚</div>
                            <div class="node-content">
                                <h4><?php echo htmlspecialchars($selected_course); ?></h4>
                                <p>Build your foundational knowledge</p>
                            </div>
                        </div>
                    </div>

                    <!-- Connection Line -->
                    <div class="map-connector">
                        <div class="connector-line"></div>
                        <div class="connector-arrow">↓</div>
                    </div>

                    <!-- Intermediate Level -->
                    <div class="map-level">
                        <h3 class="level-title">Intermediate</h3>
                        <div class="map-node intermediate-node">
                            <div class="node-icon">🎓</div>
                            <div class="node-content">
                                <h4>Advanced Studies</h4>
                                <p>Specialize and gain expertise</p>
                            </div>
                        </div>
                    </div>

                    <!-- Connection Line -->
                    <div class="map-connector">
                        <div class="connector-line"></div>
                        <div class="connector-arrow">↓</div>
                    </div>

                    <!-- Professional Level -->
                    <div class="map-level">
                        <h3 class="level-title">Professional</h3>
                        <div class="map-nodes">
                            <?php
                            $career = $course_career_map[$selected_course];
                            $paths = array_slice($career['paths'], 0, 3); // Show first 3 career paths
                            foreach ($paths as $index => $path):
                            ?>
                                <div class="map-node career-node" style="animation-delay: <?php echo $index * 0.2; ?>s">
                                    <div class="node-icon">💼</div>
                                    <div class="node-content">
                                        <h4><?php echo htmlspecialchars($path); ?></h4>
                                        <p><?php echo htmlspecialchars($career['salary_range']); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Connection Line -->
                    <div class="map-connector">
                        <div class="connector-line"></div>
                        <div class="connector-arrow">↓</div>
                    </div>

                    <!-- Leadership Level -->
                    <div class="map-level">
                        <h3 class="level-title">Leadership</h3>
                        <div class="map-node leadership-node">
                            <div class="node-icon">👔</div>
                            <div class="node-content">
                                <h4>Senior Roles</h4>
                                <p>Lead teams and drive innovation</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="career-grid">
            <?php foreach ($career_paths as $career): ?>
                <div class="career-card">
                    <div class="career-header">
                        <div class="career-icon"><?php echo $career['icon']; ?></div>
                        <div class="career-title"><?php echo htmlspecialchars($career['title']); ?></div>
                    </div>

                    <div class="relevance-badge">Relevance: <?php echo $career['relevance']; ?>%</div>

                    <p class="career-description"><?php echo htmlspecialchars($career['description']); ?></p>

                    <div class="career-paths-list">
                        <h4>Career Options:</h4>
                        <div class="path-tags">
                            <?php foreach ($career['paths'] as $path): ?>
                                <span class="path-tag"><?php echo htmlspecialchars($path); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="skills-section">
                        <h4>Key Skills:</h4>
                        <div class="skills-list">
                            <?php foreach ($career['skills'] as $skill): ?>
                                <span class="skill-tag"><?php echo htmlspecialchars($skill); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="career-details">
                        <div class="career-detail-item">
                            <span class="detail-label">Salary Range:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($career['salary_range']); ?></span>
                        </div>
                        <div class="career-detail-item">
                            <span class="detail-label">Growth Potential:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($career['growth']); ?></span>
                        </div>
                    </div>

                    <a href="career_path.php?course=<?php echo urlencode($career['title']); ?>" class="action-btn">View Career Map →</a>
                    <a href="resources.php?course=<?php echo urlencode($career['title']); ?>" class="action-btn" style="margin-left: 1rem;">Explore Videos & Resources →</a>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
</body>
</html>
