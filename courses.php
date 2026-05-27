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

// Get quiz performance
$quiz_performance = $conn->query("SELECT q.subject, AVG(qa.score/qa.total_questions)*100 as avg_score
                                 FROM quiz_attempts qa
                                 JOIN quizzes q ON qa.quiz_id = q.id
                                 WHERE qa.student_roll_number = '$roll_number'
                                 GROUP BY q.subject");

$subject_scores = [];
while ($row = $quiz_performance->fetch_assoc()) {
    $subject_scores[$row['subject']] = $row['avg_score'];
}

// Get certificates for better personalization
$certificates = $conn->query("SELECT * FROM certificates WHERE student_roll_number = '$roll_number'");
$has_math_cert = false;
$has_science_cert = false;
$has_english_cert = false;
$has_computer_cert = false;

while ($cert = $certificates->fetch_assoc()) {
    $cert_name = strtolower($cert['certificate_name']);
    if (strpos($cert_name, 'math') !== false) $has_math_cert = true;
    if (strpos($cert_name, 'science') !== false) $has_science_cert = true;
    if (strpos($cert_name, 'english') !== false) $has_english_cert = true;
    if (strpos($cert_name, 'computer') !== false || strpos($cert_name, 'programming') !== false) $has_computer_cert = true;
}

// Get career quiz results for better personalization
$career_quiz_results = $conn->query("SELECT results FROM career_quiz_results WHERE student_roll_number = '$roll_number' ORDER BY completed_at DESC LIMIT 1");
$career_interests = [];
if ($career_quiz_results->num_rows > 0) {
    $results = json_decode($career_quiz_results->fetch_assoc()['results'], true);
    if ($results) {
        // Get top 3 career interests
        usort($results, function($a, $b) {
            return $b['score'] - $a['score'];
        });
        $career_interests = array_slice(array_column($results, 'category'), 0, 3);
    }
}

// Generate highly personalized courses
$courses = [];

// Priority 1: Remedial courses for weak areas (score < 60)
foreach ($subject_scores as $subject => $score) {
    if ($score < 60) {
        switch ($subject) {
            case 'Mathematics':
                $courses[] = [
                    'title' => 'Mathematics Fundamentals',
                    'description' => 'Your math scores indicate a need for foundational skills. Master algebra, geometry, and basic calculus.',
                    'platform' => 'Khan Academy',
                    'duration' => '8 weeks',
                    'level' => 'Beginner',
                    'price' => 'Free',
                    'rating' => 4.8,
                    'url' => 'https://www.khanacademy.org/math',
                    'category' => 'remedial',
                    'priority' => 'high',
                    'reason' => 'Based on your quiz performance in Mathematics'
                ];
                break;
            case 'Science':
                $courses[] = [
                    'title' => 'Basic Science Concepts',
                    'description' => 'Build strong science fundamentals in physics, chemistry, and biology.',
                    'platform' => 'Coursera',
                    'duration' => '6 weeks',
                    'level' => 'Beginner',
                    'price' => 'Free to audit',
                    'rating' => 4.6,
                    'url' => 'https://www.coursera.org/learn/science',
                    'category' => 'remedial',
                    'priority' => 'high',
                    'reason' => 'Based on your quiz performance in Science'
                ];
                break;
            case 'English':
                $courses[] = [
                    'title' => 'English Language Skills',
                    'description' => 'Improve grammar, vocabulary, reading, and writing skills for better communication.',
                    'platform' => 'edX',
                    'duration' => '10 weeks',
                    'level' => 'Intermediate',
                    'price' => 'Free',
                    'rating' => 4.7,
                    'url' => 'https://www.edx.org/learn/english',
                    'category' => 'remedial',
                    'priority' => 'high',
                    'reason' => 'Based on your quiz performance in English'
                ];
                break;
        }
    }
}

// Priority 2: Career-aligned courses based on aptitude test results
if (!empty($career_interests)) {
    if (in_array('technology', $career_interests)) {
        $courses[] = [
            'title' => 'Introduction to Computer Science',
            'description' => 'Perfect match for your technology interests! Learn programming fundamentals and computational thinking.',
            'platform' => 'Harvard CS50',
            'duration' => '12 weeks',
            'level' => 'Beginner',
            'price' => 'Free',
            'rating' => 4.9,
            'url' => 'https://cs50.harvard.edu/college/2023/spring/',
            'category' => 'career',
            'priority' => 'high',
            'reason' => 'Matches your Technology career interests from aptitude test'
        ];
    }
    if (in_array('business', $career_interests)) {
        $courses[] = [
            'title' => 'Business Communication',
            'description' => 'Essential business communication skills aligned with your career interests.',
            'platform' => 'Coursera',
            'duration' => '8 weeks',
            'level' => 'Intermediate',
            'price' => 'Free to audit',
            'rating' => 4.7,
            'url' => 'https://www.coursera.org/learn/business-communication',
            'category' => 'career',
            'priority' => 'high',
            'reason' => 'Matches your Business career interests from aptitude test'
        ];
    }
    if (in_array('science', $career_interests)) {
        $courses[] = [
            'title' => 'Research Methodology in Science',
            'description' => 'Scientific research methods that align with your analytical interests.',
            'platform' => 'Coursera',
            'duration' => '8 weeks',
            'level' => 'Advanced',
            'price' => '₹3,800',
            'rating' => 4.5,
            'url' => 'https://www.coursera.org/specializations/research-methods',
            'category' => 'career',
            'priority' => 'high',
            'reason' => 'Matches your Science career interests from aptitude test'
        ];
    }
}

// Priority 3: Advanced courses for strong performers (score >= 80)
foreach ($subject_scores as $subject => $score) {
    if ($score >= 80) {
        switch ($subject) {
            case 'Mathematics':
                $courses[] = [
                    'title' => 'Advanced Calculus & Linear Algebra',
                    'description' => 'Outstanding performance! Advance your mathematical expertise with advanced concepts.',
                    'platform' => 'MIT OpenCourseWare',
                    'duration' => '12 weeks',
                    'level' => 'Advanced',
                    'price' => 'Free',
                    'rating' => 4.9,
                    'url' => 'https://ocw.mit.edu/courses/mathematics/',
                    'category' => 'advanced',
                    'priority' => 'medium',
                    'reason' => 'Excellent performance in Mathematics - ready for advanced topics'
                ];
                break;
            case 'Science':
                $courses[] = [
                    'title' => 'Research Methodology in Science',
                    'description' => 'Your strong science foundation qualifies you for advanced research methods.',
                    'platform' => 'Coursera',
                    'duration' => '8 weeks',
                    'level' => 'Advanced',
                    'price' => '₹3,800',
                    'rating' => 4.5,
                    'url' => 'https://www.coursera.org/specializations/research-methods',
                    'category' => 'advanced',
                    'priority' => 'medium',
                    'reason' => 'Strong performance in Science - ready for advanced research'
                ];
                break;
            case 'English':
                $courses[] = [
                    'title' => 'Academic Writing & Research',
                    'description' => 'Leverage your English proficiency for advanced academic writing skills.',
                    'platform' => 'FutureLearn',
                    'duration' => '6 weeks',
                    'level' => 'Advanced',
                    'price' => 'Free',
                    'rating' => 4.4,
                    'url' => 'https://www.futurelearn.com/subjects/education-courses/academic-writing',
                    'category' => 'advanced',
                    'priority' => 'medium',
                    'reason' => 'Excellent English skills - ready for advanced writing'
                ];
                break;
        }
    }
}

// Priority 4: Certificate-based recommendations
if ($has_computer_cert) {
    $courses[] = [
        'title' => 'Advanced Programming & Software Development',
        'description' => 'Build on your computer certificate with advanced programming concepts.',
        'platform' => 'Udacity',
        'duration' => '16 weeks',
        'level' => 'Intermediate',
        'price' => '₹5,000',
        'rating' => 4.8,
        'url' => 'https://www.udacity.com/course/intro-to-programming-nanodegree--nd000',
        'category' => 'certificate',
        'priority' => 'medium',
        'reason' => 'Complements your Computer Science certificate'
    ];
}

// Priority 5: General skill development (always include)
$general_courses = [
    [
        'title' => 'Digital Skills for the Modern World',
        'description' => 'Essential digital literacy and productivity tools for career success in any field.',
        'platform' => 'Google Digital Garage',
        'duration' => '4 weeks',
        'level' => 'Beginner',
        'price' => 'Free',
        'rating' => 4.6,
        'url' => 'https://learndigital.withgoogle.com/digitalgarage',
        'category' => 'general',
        'priority' => 'low',
        'reason' => 'Essential digital skills for modern careers'
    ]
];

$courses = array_merge($courses, $general_courses);

// Sort courses by priority (high -> medium -> low)
usort($courses, function($a, $b) {
    $priority_order = ['high' => 3, 'medium' => 2, 'low' => 1];
    return $priority_order[$b['priority']] <=> $priority_order[$a['priority']];
});

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses - ShikshaSetu</title>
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

        .filter-section {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .filter-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 0.5rem 1rem;
            border: 2px solid #3498db;
            background: white;
            color: #3498db;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .filter-btn:hover, .filter-btn.active {
            background: #3498db;
            color: white;
        }

        .priority-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .priority-high {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
        }

        .priority-medium {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
        }

        .priority-low {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
            color: white;
        }

        .reason-text {
            font-size: 0.8rem;
            color: #666;
            font-style: italic;
            margin-bottom: 0.5rem;
        }

        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
        }

        .course-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            border-color: #3498db;
        }

        .course-header {
            margin-bottom: 1rem;
        }

        .course-title {
            font-size: 1.3rem;
            color: #1e3c72;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }

        .course-description {
            color: #555;
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .course-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .meta-item {
            display: flex;
            flex-direction: column;
        }

        .meta-label {
            font-size: 0.8rem;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.25rem;
        }

        .meta-value {
            font-size: 1rem;
            color: #1e3c72;
            font-weight: bold;
        }

        .course-platform {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .rating-section {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .stars {
            color: #f39c12;
            font-size: 1rem;
        }

        .rating-text {
            color: #666;
            font-size: 0.9rem;
        }

        .course-category {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .category-remedial {
            background: #ffeaa7;
            color: #d63031;
        }

        .category-advanced {
            background: #55efc4;
            color: #00b894;
        }

        .category-general {
            background: #fdcb6e;
            color: #e17055;
        }

        .enroll-btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: transform 0.3s ease;
            width: 100%;
            text-align: center;
        }

        .enroll-btn:hover {
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 0 1rem;
            }

            .courses-grid {
                grid-template-columns: 1fr;
            }

            .filter-buttons {
                justify-content: center;
            }

            .course-meta {
                grid-template-columns: 1fr;
            }

            .page-title h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="nav-bar">
        <div class="nav-content">
            <a href="dashboard.php" class="nav-item">
                <div class="nav-icon">🏠</div>
                <div class="nav-text">Dashboard</div>
            </a>
            <a href="career_path.php" class="nav-item">
                <div class="nav-icon">🎯</div>
                <div class="nav-text">Career Path</div>
            </a>
            <a href="courses.php" class="nav-item active">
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
        <div class="page-title">
            <h1>📚 Personalized Course Recommendations</h1>
            <p>Courses tailored to your academic performance and career goals.</p>
        </div>

        <div class="filter-section">
            <div class="filter-buttons">
                <button class="filter-btn active" onclick="filterCourses('all')">All Courses</button>
                <button class="filter-btn" onclick="filterCourses('remedial')">Remedial</button>
                <button class="filter-btn" onclick="filterCourses('career')">Career-Aligned</button>
                <button class="filter-btn" onclick="filterCourses('advanced')">Advanced</button>
                <button class="filter-btn" onclick="filterCourses('certificate')">Certificate-Based</button>
                <button class="filter-btn" onclick="filterCourses('general')">General Skills</button>
            </div>
        </div>

        <div class="courses-grid" id="coursesGrid">
            <?php foreach ($courses as $course): ?>
                <div class="course-card" data-category="<?php echo $course['category']; ?>">
                    <div class="course-header">
                        <h3 class="course-title"><?php echo htmlspecialchars($course['title']); ?></h3>
                        <?php if (isset($course['priority'])): ?>
                            <span class="priority-badge priority-<?php echo $course['priority']; ?>">
                                <?php echo ucfirst($course['priority']); ?> Priority
                            </span>
                        <?php endif; ?>
                        <?php if (isset($course['reason'])): ?>
                            <p class="reason-text">💡 <?php echo htmlspecialchars($course['reason']); ?></p>
                        <?php endif; ?>
                        <p class="course-description"><?php echo htmlspecialchars($course['description']); ?></p>
                    </div>

                    <span class="course-platform"><?php echo htmlspecialchars($course['platform']); ?></span>

                    <div class="course-meta">
                        <div class="meta-item">
                            <span class="meta-label">Duration</span>
                            <span class="meta-value"><?php echo htmlspecialchars($course['duration']); ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Level</span>
                            <span class="meta-value"><?php echo htmlspecialchars($course['level']); ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Price</span>
                            <span class="meta-value"><?php echo htmlspecialchars($course['price']); ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Rating</span>
                            <span class="meta-value"><?php echo htmlspecialchars($course['rating']); ?> ⭐</span>
                        </div>
                    </div>

                    <span class="course-category category-<?php echo $course['category']; ?>">
                        <?php echo ucfirst($course['category']); ?>
                    </span>

                    <div class="course-actions" style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                        <a href="<?php echo htmlspecialchars($course['url']); ?>" target="_blank" class="enroll-btn" style="flex: 1;">Enroll Now →</a>
                        <a href="career_path.php?course=<?php echo urlencode($course['title']); ?>" class="action-btn" style="flex: 1; text-align: center; padding: 0.75rem 1rem; font-size: 0.9rem;">Explore Career Path</a>
                        <a href="resources.php?course=<?php echo urlencode($course['title']); ?>" class="action-btn" style="flex: 1; text-align: center; padding: 0.75rem 1rem; font-size: 0.9rem;">View E-Resources</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <script>
        function filterCourses(category) {
            const cards = document.querySelectorAll('.course-card');
            const buttons = document.querySelectorAll('.filter-btn');

            // Update active button
            buttons.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');

            // Filter cards
            cards.forEach(card => {
                if (category === 'all' || card.dataset.category === category) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>
