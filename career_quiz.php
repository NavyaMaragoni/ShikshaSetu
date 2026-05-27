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

// Store quiz results in database if submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quiz_results'])) {
    $results = json_decode($_POST['quiz_results'], true);
    if ($results) {
        // Store career quiz results
        $check_existing = "SELECT id FROM career_quiz_results WHERE student_roll_number = '$roll_number'";
        $existing = $conn->query($check_existing);

        if ($existing->num_rows > 0) {
            // Update existing results
            $update = "UPDATE career_quiz_results SET results = '" . $conn->real_escape_string(json_encode($results)) . "', completed_at = NOW() WHERE student_roll_number = '$roll_number'";
            $conn->query($update);
        } else {
            // Insert new results
            $insert = "INSERT INTO career_quiz_results (student_roll_number, results, completed_at) VALUES ('$roll_number', '" . $conn->real_escape_string(json_encode($results)) . "', NOW())";
            $conn->query($insert);
        }

        // Generate career recommendations based on quiz results
        generateCareerRecommendations($conn, $roll_number, $results);

        // Award gamification points
        awardQuizPoints($conn, $roll_number, $results);
    }
}

function generateCareerRecommendations($conn, $roll_number, $results) {
    // Clear old career recommendations
    $conn->query("DELETE FROM recommendations WHERE student_roll_number = '$roll_number' AND based_on LIKE '%Career Quiz%'");

    // Get top 3 career categories
    $topCareers = array_slice($results, 0, 3);

    $careerVideos = [
        'technology' => [
            ['title' => 'Introduction to Computer Science', 'url' => 'https://www.youtube.com/watch?v=8aGhZQkoFbQ', 'platform' => 'YouTube'],
            ['title' => 'Programming Fundamentals', 'url' => 'https://www.youtube.com/watch?v=WPvGqX-TXP0', 'platform' => 'YouTube'],
            ['title' => 'Web Development Crash Course', 'url' => 'https://www.youtube.com/watch?v=yfoY53QXEnI', 'platform' => 'YouTube']
        ],
        'business' => [
            ['title' => 'Business Fundamentals', 'url' => 'https://www.youtube.com/watch?v=6h3eF5m6c', 'platform' => 'YouTube'],
            ['title' => 'Entrepreneurship 101', 'url' => 'https://www.youtube.com/watch?v=0zvrGiPkVcs', 'platform' => 'YouTube'],
            ['title' => 'Marketing Strategies', 'url' => 'https://www.youtube.com/watch?v=4P0YKhK0vMQ', 'platform' => 'YouTube']
        ],
        'creative' => [
            ['title' => 'Graphic Design Basics', 'url' => 'https://www.youtube.com/watch?v=WONZVnCmsJc', 'platform' => 'YouTube'],
            ['title' => 'Digital Art Tutorial', 'url' => 'https://www.youtube.com/watch?v=8V7r0B3z2', 'platform' => 'YouTube'],
            ['title' => 'Photography Fundamentals', 'url' => 'https://www.youtube.com/watch?v=6EO5n9iZ', 'platform' => 'YouTube']
        ],
        'healthcare' => [
            ['title' => 'Healthcare Career Paths', 'url' => 'https://www.youtube.com/watch?v=example1', 'platform' => 'YouTube'],
            ['title' => 'Medical Science Basics', 'url' => 'https://www.youtube.com/watch?v=example2', 'platform' => 'YouTube'],
            ['title' => 'Nursing Fundamentals', 'url' => 'https://www.youtube.com/watch?v=example3', 'platform' => 'YouTube']
        ],
        'engineering' => [
            ['title' => 'Engineering Principles', 'url' => 'https://www.youtube.com/watch?v=example4', 'platform' => 'YouTube'],
            ['title' => 'Mechanical Engineering', 'url' => 'https://www.youtube.com/watch?v=example5', 'platform' => 'YouTube'],
            ['title' => 'Electrical Engineering', 'url' => 'https://www.youtube.com/watch?v=example6', 'platform' => 'YouTube']
        ],
        'science' => [
            ['title' => 'Scientific Method', 'url' => 'https://www.youtube.com/watch?v=example7', 'platform' => 'YouTube'],
            ['title' => 'Research Skills', 'url' => 'https://www.youtube.com/watch?v=example8', 'platform' => 'YouTube'],
            ['title' => 'Data Analysis', 'url' => 'https://www.youtube.com/watch?v=example9', 'platform' => 'YouTube']
        ],
        'social' => [
            ['title' => 'Psychology Fundamentals', 'url' => 'https://www.youtube.com/watch?v=example10', 'platform' => 'YouTube'],
            ['title' => 'Education Methods', 'url' => 'https://www.youtube.com/watch?v=example11', 'platform' => 'YouTube'],
            ['title' => 'Social Work', 'url' => 'https://www.youtube.com/watch?v=example12', 'platform' => 'YouTube']
        ],
        'law' => [
            ['title' => 'Legal System Basics', 'url' => 'https://www.youtube.com/watch?v=example13', 'platform' => 'YouTube'],
            ['title' => 'Communication Skills', 'url' => 'https://www.youtube.com/watch?v=example14', 'platform' => 'YouTube'],
            ['title' => 'Public Speaking', 'url' => 'https://www.youtube.com/watch?v=example15', 'platform' => 'YouTube']
        ]
    ];

    foreach ($topCareers as $career) {
        $category = $career['category'];
        $videos = $careerVideos[$category] ?? [];

        // Insert video recommendations
        foreach ($videos as $video) {
            $insert_video = "INSERT INTO recommendations (student_roll_number, recommendation_type, title, description, url, relevance_score, based_on)
                            VALUES ('$roll_number', 'video', '{$video['title']}', 'Recommended video for {$category} career development', '{$video['url']}', 0.9, 'Career Quiz Results')";
            $conn->query($insert_video);
        }

        // Insert course recommendations
        $course_title = ucfirst($category) . " Career Development Course";
        $insert_course = "INSERT INTO recommendations (student_roll_number, recommendation_type, title, description, url, relevance_score, based_on)
                        VALUES ('$roll_number', 'course', '$course_title', 'Comprehensive course for {$category} career path', '#', 0.95, 'Career Quiz Results')";
        $conn->query($insert_course);
    }
}

function awardQuizPoints($conn, $roll_number, $results) {
    // Award points based on quiz completion
    $points = 100; // Base points for completing quiz

    // Bonus points for high scores in top categories
    $topScore = $results[0]['score'];
    if ($topScore >= 35) {
        $points += 50; // Bonus for strong aptitude
    }

    // Check if gamification table exists, if not create it
    $table_check = $conn->query("SHOW TABLES LIKE 'gamification'");
    if ($table_check->num_rows == 0) {
        $create_table = "CREATE TABLE gamification (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_roll_number VARCHAR(50),
            points INT DEFAULT 0,
            badges TEXT,
            achievements TEXT,
            last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_student (student_roll_number)
        )";
        $conn->query($create_table);
    }

    // Update or insert gamification points
    $check_points = "SELECT id, points FROM gamification WHERE student_roll_number = '$roll_number'";
    $existing_points = $conn->query($check_points);

    if ($existing_points->num_rows > 0) {
        $current_points = $existing_points->fetch_assoc()['points'];
        $new_points = $current_points + $points;
        $update_points = "UPDATE gamification SET points = $new_points WHERE student_roll_number = '$roll_number'";
        $conn->query($update_points);
    } else {
        $insert_points = "INSERT INTO gamification (student_roll_number, points) VALUES ('$roll_number', $points)";
        $conn->query($insert_points);
    }

    // Award badges based on performance
    awardBadges($conn, $roll_number, $results);
}

function awardBadges($conn, $roll_number, $results) {
    $badges = [];

    // Career Explorer badge for completing quiz
    $badges[] = 'Career Explorer';

    // Top Performer badge for high scores
    $topScore = $results[0]['score'];
    if ($topScore >= 35) {
        $badges[] = 'Top Performer';
    }

    // Well-Rounded badge for balanced scores
    $balanced = true;
    foreach ($results as $result) {
        if ($result['score'] < 20) {
            $balanced = false;
            break;
        }
    }
    if ($balanced) {
        $badges[] = 'Well-Rounded';
    }

    // Update badges in database
    $badges_json = json_encode($badges);
    $update_badges = "UPDATE gamification SET badges = '$badges_json' WHERE student_roll_number = '$roll_number'";
    $conn->query($update_badges);
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Career Aptitude Quiz - ShikshaSetu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <style>
        .progress-bar {
            transition: width 0.3s ease;
        }
        .option-btn {
            transition: all 0.2s ease;
        }
        .option-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .option-btn.selected {
            border-color: #4f46e5;
            background-color: #eef2ff;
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

        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen">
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
            <a href="career_quiz.php" class="nav-item active">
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

    <header class="bg-gradient-to-r from-indigo-600 to-blue-600 text-white py-4 shadow-lg">
        <div class="max-w-6xl mx-auto px-6 flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center">
                    <span class="text-indigo-600 font-bold text-xl">🎓</span>
                </div>
                <div>
                    <h1 class="text-2xl font-bold">ShikshaSetu</h1>
                    <p class="text-indigo-100 text-sm">Your Path to Success</p>
                </div>
            </div>
            <a href="dashboard.php" class="bg-white text-indigo-600 px-4 py-2 rounded-lg hover:bg-indigo-50 transition-colors font-medium">
                ← Back to Dashboard
            </a>
        </div>
    </header>

    <div id="quiz-container" class="max-w-4xl mx-auto p-6">
        <!-- Quiz Introduction -->
        <div id="intro-screen" class="bg-white rounded-2xl shadow-xl p-8 text-center fade-in">
            <div class="mb-6">
                <div class="w-20 h-20 bg-indigo-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-10 h-10 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h1 class="text-3xl font-bold text-gray-800 mb-4">Career Aptitude Quiz</h1>
                <p class="text-gray-600 text-lg mb-6">Discover your ideal career path with our comprehensive 100-question assessment</p>

                <div class="grid md:grid-cols-3 gap-6 mb-8">
                    <div class="bg-indigo-50 p-4 rounded-lg">
                        <div class="text-2xl mb-2">🎯</div>
                        <h3 class="font-semibold text-gray-800">Personalized Results</h3>
                        <p class="text-sm text-gray-600">Get tailored career recommendations based on your interests</p>
                    </div>
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <div class="text-2xl mb-2">📊</div>
                        <h3 class="font-semibold text-gray-800">8 Career Categories</h3>
                        <p class="text-sm text-gray-600">Technology, Business, Healthcare, Engineering & more</p>
                    </div>
                    <div class="bg-purple-50 p-4 rounded-lg">
                        <div class="text-2xl mb-2">⏱️</div>
                        <h3 class="font-semibold text-gray-800">15-20 Minutes</h3>
                        <p class="text-sm text-gray-600">Complete assessment at your own pace</p>
                    </div>
                </div>

                <button id="start-quiz-btn" class="bg-indigo-600 text-white px-8 py-4 rounded-lg hover:bg-indigo-700 transition-colors font-semibold text-lg shadow-lg">
                    Start Career Quiz →
                </button>
            </div>
        </div>

        <!-- Quiz Questions -->
        <div id="quiz-screen" class="bg-white rounded-2xl shadow-xl p-8 hidden fade-in">
            <div class="mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-2xl font-bold text-gray-800">Career Assessment</h2>
                    <span id="question-counter" class="text-lg font-semibold text-indigo-600">1 / 100</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-3">
                    <div id="progress-bar" class="progress-bar bg-indigo-600 h-3 rounded-full" style="width: 1%"></div>
                </div>
            </div>

            <div id="question-container" class="mb-8">
                <!-- Questions will be loaded here -->
            </div>

            <div class="flex justify-between">
                <button id="prev-btn" class="bg-gray-300 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-400 transition-colors font-medium disabled:opacity-50 disabled:cursor-not-allowed">
                    ← Previous
                </button>
                <button id="next-btn" class="bg-indigo-600 text-white px-6 py-3 rounded-lg hover:bg-indigo-700 transition-colors font-medium">
                    Next →
                </button>
            </div>
        </div>

        <!-- Results Screen -->
        <div id="results-screen" class="bg-white rounded-2xl shadow-xl p-8 hidden fade-in">
            <div class="text-center mb-8">
                <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-12 h-12 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path>
                    </svg>
                </div>
                <h1 class="text-3xl font-bold text-gray-800 mb-2">Your Career Profile Results</h1>
                <p class="text-gray-600">Based on your responses, here are your top career matches</p>
            </div>

            <div id="results-content">
                <!-- Results will be loaded here -->
            </div>

            <div class="mt-8 flex gap-4 justify-center">
                <button id="retake-quiz-btn" class="bg-indigo-600 text-white px-6 py-3 rounded-lg hover:bg-indigo-700 transition-colors font-medium">
                    Retake Quiz
                </button>
                <a href="courses.php" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition-colors font-medium">
                    Explore Courses →
                </a>
            </div>
        </div>
    </div>

    <script>
        // Quiz data
        const questions = [
            // Technology & Computer Science (1-15)
            { id: 1, question: "I enjoy solving complex logical problems", category: "technology", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 2, question: "I like working with computers and software", category: "technology", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 3, question: "Building and creating digital products excites me", category: "technology", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 4, question: "I enjoy learning new programming languages", category: "technology", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 5, question: "Analyzing data patterns interests me", category: "technology", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 6, question: "I'm fascinated by artificial intelligence and machine learning", category: "technology", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 7, question: "Cybersecurity and protecting systems appeals to me", category: "technology", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 8, question: "I enjoy troubleshooting technical problems", category: "technology", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 9, question: "Working with databases and large datasets interests me", category: "technology", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 10, question: "I like staying updated with latest tech trends", category: "technology", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 11, question: "Mobile app development sounds exciting", category: "technology", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 12, question: "I enjoy automating repetitive tasks", category: "technology", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 13, question: "Cloud computing and infrastructure interest me", category: "technology", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 14, question: "I like designing user interfaces and experiences", category: "technology", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 15, question: "Gaming and game development fascinate me", category: "technology", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },

            // Business & Management (16-30)
            { id: 16, question: "I enjoy leading teams and projects", category: "business", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 17, question: "Understanding how businesses work interests me", category: "business", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 18, question: "I like analyzing market trends and competition", category: "business", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 19, question: "Entrepreneurship and starting businesses excites me", category: "business", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 20, question: "I'm good at making strategic decisions", category: "business", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 21, question: "Marketing and brand building appeal to me", category: "business", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 22, question: "Financial planning and investment interest me", category: "business", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 23, question: "Human resource management sounds interesting", category: "business", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 24, question: "I enjoy negotiating and closing deals", category: "business", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 25, question: "Supply chain and logistics fascinate me", category: "business", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 26, question: "I like creating business strategies", category: "business", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 27, question: "Economics and global markets interest me", category: "business", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 28, question: "Project management appeals to me", category: "business", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 29, question: "I enjoy working with numbers and financial data", category: "business", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 30, question: "Consulting and advising businesses sounds rewarding", category: "business", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },

            // Creative Arts & Design (31-45)
            { id: 31, question: "I have a strong artistic and creative side", category: "creative", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 32, question: "Visual design and aesthetics matter to me", category: "creative", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 33, question: "I enjoy expressing ideas through visual media", category: "creative", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 34, question: "Photography and videography interest me", category: "creative", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 35, question: "Animation and motion graphics fascinate me", category: "creative", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 36, question: "I like working with colors, shapes, and compositions", category: "creative", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 37, question: "Fashion design and styling appeal to me", category: "creative", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 38, question: "Interior design and architecture interest me", category: "creative", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 39, question: "I enjoy creative writing and storytelling", category: "creative", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 40, question: "Graphic design and branding excite me", category: "creative", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 41, question: "Music production and sound design interest me", category: "creative", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 42, question: "Film making and video editing appeal to me", category: "creative", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 43, question: "3D modeling and digital sculpting fascinate me", category: "creative", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 44, question: "I like creating visual content for social media", category: "creative", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 45, question: "Advertising and creative campaigns interest me", category: "creative", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },

            // Healthcare & Medicine (46-60)
            { id: 46, question: "I want to help people improve their health", category: "healthcare", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 47, question: "Biology and human anatomy fascinate me", category: "healthcare", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 48, question: "Medical science and research interest me", category: "healthcare", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 49, question: "I'm comfortable working in high-pressure situations", category: "healthcare", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 50, question: "Nursing and patient care appeal to me", category: "healthcare", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 51, question: "Pharmacy and medication management interest me", category: "healthcare", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 52, question: "Physical therapy and rehabilitation sound rewarding", category: "healthcare", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 53, question: "Mental health and psychology fascinate me", category: "healthcare", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 54, question: "Public health and epidemiology interest me", category: "healthcare", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 55, question: "Nutrition and dietetics appeal to me", category: "healthcare", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 56, question: "Medical technology and devices fascinate me", category: "healthcare", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 57, question: "Dentistry interests me", category: "healthcare", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 58, question: "I have strong empathy and compassion for others", category: "healthcare", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 59, question: "Healthcare administration appeals to me", category: "healthcare", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 60, question: "Alternative medicine and holistic health interest me", category: "healthcare", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },

            // Engineering (61-70)
            { id: 61, question: "I enjoy understanding how things work mechanically", category: "engineering", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 62, question: "Building and designing structures interests me", category: "engineering", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 63, question: "Mathematics and physics are my strong subjects", category: "engineering", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 64, question: "Electrical circuits and electronics fascinate me", category: "engineering", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 65, question: "Renewable energy and sustainability interest me", category: "engineering", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 66, question: "Automotive engineering and vehicles appeal to me", category: "engineering", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 67, question: "Aerospace and aviation fascinate me", category: "engineering", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 68, question: "Chemical processes and materials interest me", category: "engineering", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 69, question: "Robotics and automation excite me", category: "engineering", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 70, question: "Industrial design and manufacturing appeal to me", category: "engineering", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },

            // Science & Research (71-80)
            { id: 71, question: "I enjoy conducting experiments and research", category: "science", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 72, question: "Environmental science and conservation interest me", category: "science", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 73, question: "Chemistry and chemical reactions fascinate me", category: "science", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 74, question: "Astronomy and space exploration excite me", category: "science", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 75, question: "Marine biology and ocean life interest me", category: "science", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 76, question: "Genetics and biotechnology fascinate me", category: "science", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 77, question: "I like analyzing scientific data", category: "science", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 78, question: "Climate science and meteorology interest me", category: "science", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 79, question: "Geology and earth sciences appeal to me", category: "science", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 80, question: "Theoretical physics and mathematics fascinate me", category: "science", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },

            // Social Sciences & Education (81-90)
            { id: 81, question: "I enjoy teaching and explaining concepts to others", category: "social", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 82, question: "Psychology and human behavior fascinate me", category: "social", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 83, question: "History and cultural studies interest me", category: "social", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 84, question: "Sociology and social dynamics appeal to me", category: "social", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 85, question: "I want to work with children and youth", category: "social", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 86, question: "Political science and governance interest me", category: "social", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 87, question: "Social work and community service appeal to me", category: "social", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 88, question: "Anthropology and studying cultures fascinate me", category: "social", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 89, question: "Philosophy and critical thinking interest me", category: "social", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 90, question: "Counseling and helping others solve problems appeals to me", category: "social", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },

            // Law & Communication (91-100)
            { id: 91, question: "Legal systems and justice interest me", category: "law", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 92, question: "I enjoy debating and arguing logical points", category: "law", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 93, question: "Journalism and reporting news appeal to me", category: "law", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 94, question: "Public relations and corporate communication interest me", category: "law", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 95, question: "I'm good at written and verbal communication", category: "law", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 96, question: "Media studies and broadcasting fascinate me", category: "law", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 97, question: "International relations and diplomacy interest me", category: "law", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 98, question: "Content creation and digital media appeal to me", category: "law", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 99, question: "Event management and public speaking excite me", category: "law", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
            { id: 100, question: "Translation and language studies interest me", category: "law", options: ["Strongly Agree", "Agree", "Neutral", "Disagree", "Strongly Disagree"] },
        ];

        let currentQuestion = 0;
        let answers = {};
        let showResults = false;
        let selectedQuestions = [];

        // DOM elements
        const introScreen = document.getElementById('intro-screen');
        const quizScreen = document.getElementById('quiz-screen');
        const resultsScreen = document.getElementById('results-screen');
        const questionContainer = document.getElementById('question-container');
        const questionCounter = document.getElementById('question-counter');
        const progressBar = document.getElementById('progress-bar');
        const prevBtn = document.getElementById('prev-btn');
        const nextBtn = document.getElementById('next-btn');
        const startQuizBtn = document.getElementById('start-quiz-btn');
        const retakeQuizBtn = document.getElementById('retake-quiz-btn');
        const resultsContent = document.getElementById('results-content');

        // Initialize quiz
        function initQuiz() {
            startQuizBtn.addEventListener('click', startQuiz);
            prevBtn.addEventListener('click', goBack);
            nextBtn.addEventListener('click', goNext);
            retakeQuizBtn.addEventListener('click', restartQuiz);
            updateNavigation();
        }

        function startQuiz() {
            // Randomly select 10 questions from the 100 available
            selectedQuestions = [];
            const indices = Array.from({length: questions.length}, (_, i) => i);
            for (let i = 0; i < 10 && indices.length > 0; i++) {
                const randomIndex = Math.floor(Math.random() * indices.length);
                selectedQuestions.push(questions[indices[randomIndex]]);
                indices.splice(randomIndex, 1);
            }

            introScreen.classList.add('hidden');
            quizScreen.classList.remove('hidden');
            showQuestion();
        }

        function showQuestion() {
            const question = selectedQuestions[currentQuestion];
            questionContainer.innerHTML = `
                <h3 class="text-xl font-medium text-gray-800 mb-6">${question.question}</h3>
                <div class="space-y-3">
                    ${question.options.map((option, index) => `
                        <button class="option-btn w-full p-4 text-left rounded-lg border-2 border-gray-200 hover:border-indigo-300 hover:bg-gray-50 ${answers[currentQuestion] === option ? 'selected' : ''}" data-option="${option}">
                            ${option}
                        </button>
                    `).join('')}
                </div>
            `;

            // Add click handlers to options
            document.querySelectorAll('.option-btn').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    const option = e.target.dataset.option;
                    answers[currentQuestion] = option;

                    // Update UI
                    document.querySelectorAll('.option-btn').forEach(b => b.classList.remove('selected'));
                    e.target.classList.add('selected');
                });
            });

            updateProgress();
            updateNavigation();
        }

        function updateProgress() {
            const progress = ((currentQuestion + 1) / selectedQuestions.length) * 100;
            progressBar.style.width = `${progress}%`;
            questionCounter.textContent = `${currentQuestion + 1} / ${selectedQuestions.length}`;
        }

        function updateNavigation() {
            prevBtn.disabled = currentQuestion === 0;
            nextBtn.textContent = currentQuestion === selectedQuestions.length - 1 ? 'Finish Quiz' : 'Next →';
        }

        function goBack() {
            if (currentQuestion > 0) {
                currentQuestion--;
                showQuestion();
            }
        }

        function goNext() {
            if (answers[currentQuestion]) {
                if (currentQuestion < selectedQuestions.length - 1) {
                    currentQuestion++;
                    showQuestion();
                } else {
                    showResultsScreen();
                }
            } else {
                alert('Please select an answer before continuing.');
            }
        }

        function showResultsScreen() {
            quizScreen.classList.add('hidden');
            resultsScreen.classList.remove('hidden');

            const results = calculateResults();
            const recommendations = getRecommendations(results);

            resultsContent.innerHTML = `
                <div class="mb-8">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">Your Interest Scores</h2>
                    ${results.map((result, index) => `
                        <div class="mb-3">
                            <div class="flex justify-between mb-1">
                                <span class="text-sm font-medium text-gray-700 capitalize">${result.category}</span>
                                <span class="text-sm font-medium text-gray-700">${result.score}</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-3">
                                <div class="h-3 rounded-full ${index === 0 ? 'bg-indigo-600' : index === 1 ? 'bg-indigo-500' : index === 2 ? 'bg-indigo-400' : 'bg-gray-400'}" style="width: ${(result.score / 75) * 100}%"></div>
                            </div>
                        </div>
                    `).join('')}
                </div>

                <div class="mb-8">
                    <h2 class="text-2xl font-semibold text-gray-800 mb-4">Recommended Courses</h2>
                    ${recommendations.map((rec, index) => `
                        <div class="mb-6 p-6 bg-gradient-to-r from-indigo-50 to-blue-50 rounded-xl">
                            <h3 class="text-xl font-semibold text-indigo-700 mb-3">
                                ${index === 0 ? '🥇' : index === 1 ? '🥈' : '🥉'} ${rec.title}
                            </h3>
                            <ul class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                ${rec.courses.map(course => `
                                    <li class="text-gray-700 flex items-center">
                                        <span class="text-indigo-500 mr-2">•</span>
                                        ${course}
                                    </li>
                                `).join('')}
                            </ul>
                        </div>
                    `).join('')}
                </div>
            `;

            // Submit results to server
            submitResults(results);
        }

        function calculateResults() {
            const scores = {
                technology: 0,
                business: 0,
                creative: 0,
                healthcare: 0,
                engineering: 0,
                science: 0,
                social: 0,
                law: 0,
            };

            const scoreMap = {
                "Strongly Agree": 5,
                "Agree": 4,
                "Neutral": 3,
                "Disagree": 2,
                "Strongly Disagree": 1,
            };

            Object.keys(answers).forEach((questionIndex) => {
                const question = selectedQuestions[questionIndex];
                const answer = answers[questionIndex];
                scores[question.category] += scoreMap[answer];
            });

            // Convert to array and sort
            const results = Object.keys(scores).map(category => ({
                category,
                score: scores[category]
            })).sort((a, b) => b.score - a.score);

            return results;
        }

        function getRecommendations(results) {
            const recommendations = {
                technology: { title: "Technology & Computer Science", courses: ["Computer Science", "Software Engineering", "Data Science", "Cybersecurity", "AI/ML"] },
                business: { title: "Business & Management", courses: ["Business Administration", "Finance", "Marketing", "Entrepreneurship", "Economics"] },
                creative: { title: "Creative Arts & Design", courses: ["Graphic Design", "Fine Arts", "Digital Media", "Fashion Design", "Film Production"] },
                healthcare: { title: "Healthcare & Medicine", courses: ["Nursing", "Medicine", "Pharmacy", "Physical Therapy", "Public Health"] },
                engineering: { title: "Engineering", courses: ["Mechanical Engineering", "Electrical Engineering", "Civil Engineering", "Chemical Engineering", "Aerospace Engineering"] },
                science: { title: "Science & Research", courses: ["Biology", "Chemistry", "Physics", "Environmental Science", "Mathematics"] },
                social: { title: "Social Sciences & Education", courses: ["Education", "Psychology", "Sociology", "Political Science", "Social Work"] },
                law: { title: "Law & Communication", courses: ["Law", "Journalism", "Public Relations", "International Relations", "Communication"] }
            };

            return results.slice(0, 3).map(result => recommendations[result.category]);
        }

        function submitResults(results) {
            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'quiz_results=' + encodeURIComponent(JSON.stringify(results))
            }).then(() => {
                // Redirect to career path page after submission
                window.location.href = 'career_path.php';
            });
        }

        function restartQuiz() {
            currentQuestion = 0;
            answers = {};
            selectedQuestions = [];
            resultsScreen.classList.add('hidden');
            introScreen.classList.remove('hidden');
            updateNavigation();
        }

        // Call initQuiz when DOM is loaded
        document.addEventListener('DOMContentLoaded', initQuiz);
    </script>
</body>
</html>
