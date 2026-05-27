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

// Generate personalized resources
$resources = [];

// Course-specific resources mapping
$course_resource_map = [
    'Computer Science' => [
        [
            'title' => 'CS50: Introduction to Computer Science',
            'description' => 'Harvard University\'s renowned computer science course with video lectures and problem sets.',
            'type' => 'Video Course',
            'difficulty' => 'Beginner',
            'url' => 'https://cs50.harvard.edu/college/2023/spring/',
            'icon' => '💻'
        ],
        [
            'title' => 'LeetCode Practice Platform',
            'description' => 'Coding interview preparation with thousands of algorithmic problems.',
            'type' => 'Practice Platform',
            'difficulty' => 'Intermediate',
            'url' => 'https://leetcode.com/',
            'icon' => '💡'
        ],
        [
            'title' => 'GitHub Learning Lab',
            'description' => 'Interactive courses on GitHub, collaboration, and open source development.',
            'type' => 'Learning Platform',
            'difficulty' => 'All Levels',
            'url' => 'https://lab.github.com/',
            'icon' => '📚'
        ]
    ],
    'Mathematics Fundamentals' => [
        [
            'title' => 'Khan Academy Mathematics',
            'description' => 'Comprehensive math tutorials from basic arithmetic to advanced calculus.',
            'type' => 'Video Library',
            'difficulty' => 'All Levels',
            'url' => 'https://www.khanacademy.org/math',
            'icon' => '📐'
        ],
        [
            'title' => 'Wolfram Alpha',
            'description' => 'Computational knowledge engine for solving mathematical problems.',
            'type' => 'Calculation Tool',
            'difficulty' => 'All Levels',
            'url' => 'https://www.wolframalpha.com/',
            'icon' => '🔢'
        ],
        [
            'title' => 'Desmos Graphing Calculator',
            'description' => 'Interactive graphing calculator for exploring mathematical functions.',
            'type' => 'Educational Tool',
            'difficulty' => 'All Levels',
            'url' => 'https://www.desmos.com/calculator',
            'icon' => '📈'
        ]
    ],
    'Basic Science Concepts' => [
        [
            'title' => 'Khan Academy Science',
            'description' => 'Biology, chemistry, and physics lessons with interactive exercises.',
            'type' => 'Video Library',
            'difficulty' => 'All Levels',
            'url' => 'https://www.khanacademy.org/science',
            'icon' => '🔬'
        ],
        [
            'title' => 'PhET Interactive Simulations',
            'description' => 'Interactive science and math simulations from University of Colorado.',
            'type' => 'Simulation Tool',
            'difficulty' => 'All Levels',
            'url' => 'https://phet.colorado.edu/',
            'icon' => '🧪'
        ],
        [
            'title' => 'NASA Education Resources',
            'description' => 'Space science, earth science, and STEM educational materials.',
            'type' => 'Educational Portal',
            'difficulty' => 'All Levels',
            'url' => 'https://www.nasa.gov/stem',
            'icon' => '🚀'
        ]
    ],
    'English Language Skills' => [
        [
            'title' => 'British Council LearnEnglish',
            'description' => 'Grammar, vocabulary, and skills practice for English language learners.',
            'type' => 'Language Platform',
            'difficulty' => 'All Levels',
            'url' => 'https://learnenglish.britishcouncil.org/',
            'icon' => '📝'
        ],
        [
            'title' => 'Grammarly Writing Assistant',
            'description' => 'AI-powered writing assistant for improving grammar and style.',
            'type' => 'Writing Tool',
            'difficulty' => 'All Levels',
            'url' => 'https://www.grammarly.com/',
            'icon' => '✍️'
        ],
        [
            'title' => 'TED Talks English',
            'description' => 'Inspiring talks with transcripts and interactive vocabulary exercises.',
            'type' => 'Video Library',
            'difficulty' => 'Intermediate',
            'url' => 'https://www.ted.com/topics/english',
            'icon' => '🎤'
        ]
    ],
    'Introduction to Computer Science' => [
        [
            'title' => 'Codecademy Learn to Code',
            'description' => 'Interactive coding lessons in multiple programming languages.',
            'type' => 'Coding Platform',
            'difficulty' => 'Beginner',
            'url' => 'https://www.codecademy.com/',
            'icon' => '💻'
        ],
        [
            'title' => 'freeCodeCamp',
            'description' => 'Free coding bootcamp with certifications in web development and more.',
            'type' => 'Learning Platform',
            'difficulty' => 'Beginner',
            'url' => 'https://www.freecodecamp.org/',
            'icon' => '🎓'
        ],
        [
            'title' => 'Scratch Programming',
            'description' => 'Visual programming language for beginners to learn coding concepts.',
            'type' => 'Educational Tool',
            'difficulty' => 'Beginner',
            'url' => 'https://scratch.mit.edu/',
            'icon' => '🧩'
        ]
    ],
    'Business Communication' => [
        [
            'title' => 'LinkedIn Learning Business Skills',
            'description' => 'Professional development courses in communication and business skills.',
            'type' => 'Learning Platform',
            'difficulty' => 'All Levels',
            'url' => 'https://www.linkedin.com/learning/topics/business-communication',
            'icon' => '💼'
        ],
        [
            'title' => 'Toastmasters International',
            'description' => 'Public speaking and leadership development organization.',
            'type' => 'Community Platform',
            'difficulty' => 'All Levels',
            'url' => 'https://www.toastmasters.org/',
            'icon' => '🎤'
        ],
        [
            'title' => 'Harvard Business Review',
            'description' => 'Articles and insights on business communication and leadership.',
            'type' => 'Business Publication',
            'difficulty' => 'Intermediate',
            'url' => 'https://hbr.org/topic/communication',
            'icon' => '📊'
        ]
    ],
    'Technology & Software Development' => [
        [
            'title' => 'CS50: Introduction to Computer Science',
            'description' => 'Harvard University\'s renowned computer science course with video lectures.',
            'type' => 'Video Course',
            'difficulty' => 'Beginner',
            'url' => 'https://www.youtube.com/watch?v=8aGhZQkoFbQ',
            'icon' => '💻'
        ],
        [
            'title' => 'Programming Fundamentals',
            'description' => 'Learn the basics of programming with interactive tutorials.',
            'type' => 'Video Tutorial',
            'difficulty' => 'Beginner',
            'url' => 'https://www.youtube.com/watch?v=WPvGqX-TXP0',
            'icon' => '💡'
        ],
        [
            'title' => 'Web Development Crash Course',
            'description' => 'Build websites from scratch with HTML, CSS, and JavaScript.',
            'type' => 'Video Course',
            'difficulty' => 'Beginner',
            'url' => 'https://www.youtube.com/watch?v=yfoY53QXEnI',
            'icon' => '🌐'
        ]
    ],
    'Business & Management' => [
        [
            'title' => 'Business Fundamentals Explained',
            'description' => 'Understand core business concepts and principles.',
            'type' => 'Video Course',
            'difficulty' => 'Beginner',
            'url' => 'https://www.youtube.com/watch?v=6h3eF5m6c',
            'icon' => '💼'
        ],
        [
            'title' => 'Entrepreneurship 101',
            'description' => 'Learn how to start and run your own business.',
            'type' => 'Video Course',
            'difficulty' => 'Intermediate',
            'url' => 'https://www.youtube.com/watch?v=0zvrGiPkVcs',
            'icon' => '🚀'
        ],
        [
            'title' => 'Marketing Strategies',
            'description' => 'Master digital marketing and brand building techniques.',
            'type' => 'Video Course',
            'difficulty' => 'Intermediate',
            'url' => 'https://www.youtube.com/watch?v=4P0YKhK0vMQ',
            'icon' => '📈'
        ]
    ],
    'Creative Arts & Design' => [
        [
            'title' => 'Graphic Design Basics',
            'description' => 'Learn fundamental design principles and tools.',
            'type' => 'Video Tutorial',
            'difficulty' => 'Beginner',
            'url' => 'https://www.youtube.com/watch?v=WONZVnCmsJc',
            'icon' => '🎨'
        ],
        [
            'title' => 'Digital Art Tutorial',
            'description' => 'Create stunning digital artwork with professional techniques.',
            'type' => 'Video Course',
            'difficulty' => 'Intermediate',
            'url' => 'https://www.youtube.com/watch?v=8V7r0B3z2',
            'icon' => '🖼️'
        ],
        [
            'title' => 'Photography Fundamentals',
            'description' => 'Master the art of photography and visual storytelling.',
            'type' => 'Video Course',
            'difficulty' => 'Beginner',
            'url' => 'https://www.youtube.com/watch?v=6EO5n9iZ',
            'icon' => '📷'
        ]
    ]
];

// If a specific course is selected, show related resources
if ($selected_course && isset($course_resource_map[$selected_course])) {
    $resources = $course_resource_map[$selected_course];
} else {
    // Resources based on performance (original logic)
    foreach ($subject_scores as $subject => $score) {
        if ($score < 70) {
            // Remedial resources
            switch ($subject) {
                case 'Mathematics':
                    $resources[] = [
                        'title' => 'Interactive Math Tutorials',
                        'description' => 'Step-by-step video tutorials with practice exercises for building strong foundations.',
                        'type' => 'Video Library',
                        'difficulty' => 'Beginner',
                        'url' => 'https://www.khanacademy.org/math',
                        'icon' => '📐'
                    ];
                    break;
                case 'Science':
                    $resources[] = [
                        'title' => 'Science Experiment Videos',
                        'description' => 'Visual demonstrations of key scientific concepts and hands-on experiments.',
                        'type' => 'Video Library',
                        'difficulty' => 'Intermediate',
                        'url' => 'https://www.youtube.com/c/Vsauce',
                        'icon' => '🔬'
                    ];
                    break;
                case 'English':
                    $resources[] = [
                        'title' => 'English Grammar Reference',
                        'description' => 'Comprehensive grammar rules, examples, and interactive exercises.',
                        'type' => 'Reference Guide',
                        'difficulty' => 'All Levels',
                        'url' => 'https://owl.purdue.edu/owl/english_as_a_second_language/index.html',
                        'icon' => '📖'
                    ];
                    break;
            }
        } else {
            // Advanced resources
            switch ($subject) {
                case 'Mathematics':
                    $resources[] = [
                        'title' => 'Mathematics Research Papers',
                        'description' => 'Access cutting-edge mathematical research and publications from arXiv.',
                        'type' => 'Research Database',
                        'difficulty' => 'Advanced',
                        'url' => 'https://arxiv.org/archive/math',
                        'icon' => '📊'
                    ];
                    break;
                case 'Science':
                    $resources[] = [
                        'title' => 'Scientific Journals Database',
                        'description' => 'Peer-reviewed scientific publications and research papers.',
                        'type' => 'Research Database',
                        'difficulty' => 'Advanced',
                        'url' => 'https://www.sciencedirect.com/',
                        'icon' => '🧪'
                    ];
                    break;
                case 'English':
                    $resources[] = [
                        'title' => 'Literary Analysis Tools',
                        'description' => 'Tools and resources for literary analysis, criticism, and academic research.',
                        'type' => 'Research Tools',
                        'difficulty' => 'Advanced',
                        'url' => 'https://www.jstor.org/',
                        'icon' => '📚'
                    ];
                    break;
            }
        }
    }

    // General resources
    $general_resources = [
        [
            'title' => 'Open Educational Resources',
            'description' => 'Free educational materials from universities worldwide - courses, textbooks, and more.',
            'type' => 'Resource Library',
            'difficulty' => 'All Levels',
            'url' => 'https://www.oercommons.org/',
            'icon' => '🌍'
        ],
        [
            'title' => 'Career Guidance Portal',
            'description' => 'Career counseling, job market insights, and professional development resources.',
            'type' => 'Career Portal',
            'difficulty' => 'All Levels',
            'url' => 'https://www.careers360.com/',
            'icon' => '💼'
        ],
        [
            'title' => 'Digital Learning Platform',
            'description' => 'Interactive learning modules and assessments across multiple subjects.',
            'type' => 'Learning Platform',
            'difficulty' => 'All Levels',
            'url' => 'https://www.edmodo.com/',
            'icon' => '💻'
        ],
        [
            'title' => 'Research Methodology Guide',
            'description' => 'Comprehensive guide to research methods, data analysis, and academic writing.',
            'type' => 'Reference Guide',
            'difficulty' => 'Intermediate',
            'url' => 'https://libguides.usc.edu/writingguide/methodology',
            'icon' => '🔍'
        ],
        [
            'title' => 'Online Code Editor',
            'description' => 'Write, run, and share code online with collaborative features.',
            'type' => 'Development Tool',
            'difficulty' => 'All Levels',
            'url' => 'https://replit.com/',
            'icon' => '⚡'
        ],
        [
            'title' => 'Language Learning Hub',
            'description' => 'Interactive language courses and cultural immersion experiences.',
            'type' => 'Language Platform',
            'difficulty' => 'All Levels',
            'url' => 'https://www.duolingo.com/',
            'icon' => '🗣️'
        ]
    ];

    $resources = array_merge($resources, $general_resources);
}

$conn->close();

// Get gamification data for resources page
$gamification_conn = new mysqli("127.0.0.1", "root", "linnubinnu", "miniproject");
$gamification_query = "SELECT points, badges FROM gamification WHERE student_roll_number = '$roll_number'";
$gamification_result = $gamification_conn->query($gamification_query);
$gamification_data = $gamification_result->fetch_assoc();
$points = $gamification_data['points'] ?? 0;
$badges = json_decode($gamification_data['badges'] ?? '[]', true);

// Get video watch progress (simulated)
$videos_watched = 0; // This would be tracked in a real implementation
$total_videos = count($resources);
$gamification_conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Resources - ShikshaSetu</title>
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

        .gamification-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            text-align: center;
        }

        .progress-stats {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-top: 1rem;
        }

        .stat-item {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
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

        .resources-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
        }

        .resource-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .resource-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            border-color: #3498db;
        }

        .resource-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .resource-icon {
            font-size: 2.5rem;
            width: 70px;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            color: white;
        }

        .resource-title {
            font-size: 1.3rem;
            color: #1e3c72;
            font-weight: bold;
        }

        .resource-description {
            color: #555;
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .resource-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .resource-type {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .difficulty-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .difficulty-beginner {
            background: #ffeaa7;
            color: #d63031;
        }

        .difficulty-intermediate {
            background: #fdcb6e;
            color: #e17055;
        }

        .difficulty-advanced {
            background: #e17055;
            color: #ffffff;
        }

        .difficulty-all {
            background: #55efc4;
            color: #00b894;
        }

        .access-btn {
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

        .access-btn:hover {
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 0 1rem;
            }

            .resources-grid {
                grid-template-columns: 1fr;
            }

            .filter-buttons {
                justify-content: center;
            }

            .resource-meta {
                flex-direction: column;
                gap: 0.5rem;
                align-items: flex-start;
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
            <a href="career_path.php" class="nav-item">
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
            <a href="resources.php" class="nav-item active">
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
        <!-- Gamification Banner -->
        <div class="gamification-banner">
            <h2>🎮 Your Learning Progress</h2>
            <div class="progress-stats">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $points; ?></div>
                    <div class="stat-label">Points Earned</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo count($badges); ?></div>
                    <div class="stat-label">Badges Won</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $videos_watched; ?>/<?php echo $total_videos; ?></div>
                    <div class="stat-label">Resources Explored</div>
                </div>
            </div>
        </div>

        <div class="page-title">
            <h1>📖 Curated E-Resources</h1>
            <p>
                <?php if ($selected_course): ?>
                    Resources specifically curated for <strong><?php echo htmlspecialchars($selected_course); ?></strong>
                <?php else: ?>
                    Digital learning materials and tools tailored to your academic profile and interests.
                <?php endif; ?>
            </p>
        </div>

        <div class="filter-section">
            <div class="filter-buttons">
                <button class="filter-btn active" onclick="filterResources('all')">All Resources</button>
                <button class="filter-btn" onclick="filterResources('video')">Video Libraries</button>
                <button class="filter-btn" onclick="filterResources('research')">Research Tools</button>
                <button class="filter-btn" onclick="filterResources('reference')">Reference Guides</button>
                <button class="filter-btn" onclick="filterResources('platform')">Learning Platforms</button>
            </div>
        </div>

        <div class="resources-grid" id="resourcesGrid">
            <?php foreach ($resources as $resource): ?>
                <div class="resource-card" data-type="<?php echo strtolower(str_replace(' ', '-', $resource['type'])); ?>">
                    <div class="resource-header">
                        <div class="resource-icon"><?php echo $resource['icon']; ?></div>
                        <h3 class="resource-title"><?php echo htmlspecialchars($resource['title']); ?></h3>
                    </div>

                    <p class="resource-description"><?php echo htmlspecialchars($resource['description']); ?></p>

                    <div class="resource-meta">
                        <span class="resource-type"><?php echo htmlspecialchars($resource['type']); ?></span>
                        <span class="difficulty-badge difficulty-<?php echo strtolower($resource['difficulty']); ?>">
                            <?php echo htmlspecialchars($resource['difficulty']); ?>
                        </span>
                    </div>

                    <a href="<?php echo htmlspecialchars($resource['url']); ?>" target="_blank" class="access-btn">Access Resource →</a>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <script>
        function filterResources(type) {
            const cards = document.querySelectorAll('.resource-card');
            const buttons = document.querySelectorAll('.filter-btn');

            // Update active button
            buttons.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');

            // Filter cards
            cards.forEach(card => {
                if (type === 'all' || card.dataset.type.includes(type)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>
