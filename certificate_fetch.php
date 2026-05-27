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
$digilocker_id = $_SESSION['digilocker_id'];

// Function to simulate DigiLocker certificate fetching
function fetchDigiLockerCertificates($digilocker_id, $roll_number, $conn) {
    // In a real implementation, this would connect to DigiLocker API
    // For now, we'll simulate based on the digilocker_id

    $certificates = [];

    // Simulate different certificate types based on digilocker_id patterns
    if (strpos($digilocker_id, 'Maragoni') !== false) {
        $certificates = [
            [
                'name' => 'CBSE Class 10 Certificate',
                'authority' => 'Central Board of Secondary Education',
                'issue_date' => '2020-05-15',
                'type' => 'academic',
                'grade' => 'A1',
                'document_url' => 'https://digilocker.gov.in/cert1.pdf'
            ],
            [
                'name' => 'CBSE Class 12 Certificate',
                'authority' => 'Central Board of Secondary Education',
                'issue_date' => '2022-05-20',
                'type' => 'academic',
                'grade' => 'A2',
                'document_url' => 'https://digilocker.gov.in/cert2.pdf'
            ],
            [
                'name' => 'Mathematics Olympiad Certificate',
                'authority' => 'Indian Association of Physics Teachers',
                'issue_date' => '2021-08-10',
                'type' => 'achievement',
                'grade' => 'Gold Medal',
                'document_url' => 'https://digilocker.gov.in/cert3.pdf'
            ]
        ];
    } elseif (strpos($digilocker_id, 'test') !== false) {
        $certificates = [
            [
                'name' => 'State Board Class 10 Certificate',
                'authority' => 'State Board of Education',
                'issue_date' => '2019-05-15',
                'type' => 'academic',
                'grade' => 'B1',
                'document_url' => 'https://digilocker.gov.in/cert4.pdf'
            ],
            [
                'name' => 'Science Fair Participation Certificate',
                'authority' => 'District Science Society',
                'issue_date' => '2020-12-01',
                'type' => 'achievement',
                'grade' => 'Participation',
                'document_url' => 'https://digilocker.gov.in/cert5.pdf'
            ]
        ];
    } else {
        // Default certificates for other users
        $certificates = [
            [
                'name' => 'General Education Certificate',
                'authority' => 'State Education Board',
                'issue_date' => '2021-06-15',
                'type' => 'academic',
                'grade' => 'B2',
                'document_url' => 'https://digilocker.gov.in/cert6.pdf'
            ]
        ];
    }

    // Insert certificates into database if they don't exist
    foreach ($certificates as $cert) {
        $check_cert = "SELECT id FROM certificates WHERE student_roll_number = '$roll_number' AND certificate_name = '{$cert['name']}'";
        $result = $conn->query($check_cert);

        if ($result->num_rows == 0) {
            $insert_cert = "INSERT INTO certificates (student_roll_number, certificate_name, issuing_authority, issue_date, certificate_type, grade, document_url, verified)
                           VALUES ('$roll_number', '{$cert['name']}', '{$cert['authority']}', '{$cert['issue_date']}', '{$cert['type']}', '{$cert['grade']}', '{$cert['document_url']}', TRUE)";
            $conn->query($insert_cert);
        }
    }

    return $certificates;
}

// Fetch certificates from DigiLocker
$certificates = fetchDigiLockerCertificates($digilocker_id, $roll_number, $conn);

// Generate career path recommendations based on certificates and quiz performance
function generateCareerPathRecommendations($roll_number, $conn) {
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

    // Get certificates
    $certificates = $conn->query("SELECT * FROM certificates WHERE student_roll_number = '$roll_number'");

    $career_paths = [];

    // Analyze certificates and quiz scores to recommend career paths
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

    // Generate career recommendations based on performance
    if (($subject_scores['Mathematics'] ?? 0) >= 80 && $has_math_cert) {
        $career_paths[] = [
            'title' => 'Engineering & Technology',
            'description' => 'Based on your strong mathematics performance and academic certificates, engineering fields like Computer Science, Mechanical, or Civil Engineering would be excellent choices.',
            'courses' => ['Data Structures & Algorithms', 'Engineering Mathematics', 'Physics Fundamentals'],
            'resources' => ['MIT OpenCourseWare', 'Coursera Engineering Courses', 'Khan Academy Advanced Math'],
            'relevance' => 0.95
        ];
    }

    if (($subject_scores['Science'] ?? 0) >= 75 && $has_science_cert) {
        $career_paths[] = [
            'title' => 'Medical & Healthcare',
            'description' => 'Your science background and performance indicate potential in medical sciences, biotechnology, or healthcare professions.',
            'courses' => ['Biology Fundamentals', 'Chemistry Essentials', 'Medical Terminology'],
            'resources' => ['Khan Academy Biology', 'Coursera Health Sciences', 'NCBI Research Papers'],
            'relevance' => 0.90
        ];
    }

    if (($subject_scores['English'] ?? 0) >= 70 && $has_english_cert) {
        $career_paths[] = [
            'title' => 'Business & Communication',
            'description' => 'Strong communication skills open doors to business, marketing, journalism, and public relations careers.',
            'courses' => ['Business Communication', 'Marketing Fundamentals', 'Public Speaking'],
            'resources' => ['TED Talks', 'Harvard Business Review', 'Communication Skills Books'],
            'relevance' => 0.85
        ];
    }

    // Default career paths if no specific strong areas
    if (empty($career_paths)) {
        $career_paths = [
            [
                'title' => 'General Career Development',
                'description' => 'Focus on building foundational skills across multiple disciplines to explore various career options.',
                'courses' => ['Introduction to Programming', 'Basic Mathematics', 'English Communication'],
                'resources' => ['edX Courses', 'YouTube Educational Channels', 'Library Resources'],
                'relevance' => 0.70
            ]
        ];
    }

    return $career_paths;
}

// Generate course recommendations based on certificates and quiz results
function generateCourseRecommendations($roll_number, $conn) {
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

    $courses = [];

    // Recommend courses based on weak areas
    foreach ($subject_scores as $subject => $score) {
        if ($score < 70) {
            switch ($subject) {
                case 'Mathematics':
                    $courses[] = [
                        'title' => 'Mathematics Fundamentals',
                        'description' => 'Build strong mathematical foundations with interactive lessons and practice problems.',
                        'platform' => 'Khan Academy',
                        'duration' => '4 weeks',
                        'level' => 'Beginner',
                        'url' => 'https://www.khanacademy.org/math'
                    ];
                    break;
                case 'Science':
                    $courses[] = [
                        'title' => 'Basic Science Concepts',
                        'description' => 'Comprehensive coverage of physics, chemistry, and biology fundamentals.',
                        'platform' => 'Coursera',
                        'duration' => '6 weeks',
                        'level' => 'Beginner',
                        'url' => 'https://www.coursera.org/browse/physical-science-and-engineering'
                    ];
                    break;
                case 'English':
                    $courses[] = [
                        'title' => 'English Language Skills',
                        'description' => 'Improve grammar, vocabulary, and communication skills.',
                        'platform' => 'edX',
                        'duration' => '8 weeks',
                        'level' => 'Intermediate',
                        'url' => 'https://www.edx.org/learn/english'
                    ];
                    break;
            }
        }
    }

    // Advanced courses for strong performers
    foreach ($subject_scores as $subject => $score) {
        if ($score >= 80) {
            switch ($subject) {
                case 'Mathematics':
                    $courses[] = [
                        'title' => 'Advanced Calculus & Linear Algebra',
                        'description' => 'Dive deep into advanced mathematical concepts and applications.',
                        'platform' => 'MIT OpenCourseWare',
                        'duration' => '12 weeks',
                        'level' => 'Advanced',
                        'url' => 'https://ocw.mit.edu/courses/mathematics/'
                    ];
                    break;
                case 'Science':
                    $courses[] = [
                        'title' => 'Research Methodology in Science',
                        'description' => 'Learn scientific research methods and experimental design.',
                        'platform' => 'Coursera',
                        'duration' => '8 weeks',
                        'level' => 'Advanced',
                        'url' => 'https://www.coursera.org/specializations/research-methods'
                    ];
                    break;
                case 'English':
                    $courses[] = [
                        'title' => 'Academic Writing & Research',
                        'description' => 'Master academic writing skills and research paper composition.',
                        'platform' => 'FutureLearn',
                        'duration' => '6 weeks',
                        'level' => 'Advanced',
                        'url' => 'https://www.futurelearn.com/subjects/education-courses/academic-writing'
                    ];
                    break;
            }
        }
    }

    // Default courses if no specific recommendations
    if (empty($courses)) {
        $courses = [
            [
                'title' => 'Introduction to Computer Science',
                'description' => 'Learn programming fundamentals and computational thinking.',
                'platform' => 'Harvard CS50',
                'duration' => '12 weeks',
                'level' => 'Beginner',
                'url' => 'https://cs50.harvard.edu/college/2023/spring/'
            ],
            [
                'title' => 'Digital Skills for the Modern World',
                'description' => 'Essential digital literacy and productivity tools.',
                'platform' => 'Google Digital Garage',
                'duration' => '4 weeks',
                'level' => 'Beginner',
                'url' => 'https://learndigital.withgoogle.com/digitalgarage'
            ]
        ];
    }

    return $courses;
}

// Generate e-resource recommendations
function generateResourceRecommendations($roll_number, $conn) {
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

    $resources = [];

    // Resources based on performance
    foreach ($subject_scores as $subject => $score) {
        if ($score < 70) {
            // Remedial resources
            switch ($subject) {
                case 'Mathematics':
                    $resources[] = [
                        'title' => 'Interactive Math Tutorials',
                        'description' => 'Step-by-step video tutorials with practice exercises.',
                        'type' => 'Video Library',
                        'url' => 'https://www.khanacademy.org/math',
                        'difficulty' => 'Beginner'
                    ];
                    break;
                case 'Science':
                    $resources[] = [
                        'title' => 'Science Experiment Videos',
                        'description' => 'Visual demonstrations of key scientific concepts and experiments.',
                        'type' => 'Video Library',
                        'url' => 'https://www.youtube.com/c/Vsauce',
                        'difficulty' => 'Intermediate'
                    ];
                    break;
                case 'English':
                    $resources[] = [
                        'title' => 'English Grammar Reference',
                        'description' => 'Comprehensive grammar rules and examples.',
                        'type' => 'Reference Guide',
                        'url' => 'https://owl.purdue.edu/owl/english_as_a_second_language/index.html',
                        'difficulty' => 'All Levels'
                    ];
                    break;
            }
        } else {
            // Advanced resources
            switch ($subject) {
                case 'Mathematics':
                    $resources[] = [
                        'title' => 'Mathematics Research Papers',
                        'description' => 'Access to cutting-edge mathematical research and publications.',
                        'type' => 'Research Database',
                        'url' => 'https://arxiv.org/archive/math',
                        'difficulty' => 'Advanced'
                    ];
                    break;
                case 'Science':
                    $resources[] = [
                        'title' => 'Scientific Journals Database',
                        'description' => 'Peer-reviewed scientific publications and research papers.',
                        'type' => 'Research Database',
                        'url' => 'https://www.sciencedirect.com/',
                        'difficulty' => 'Advanced'
                    ];
                    break;
                case 'English':
                    $resources[] = [
                        'title' => 'Literary Analysis Tools',
                        'description' => 'Tools and resources for literary analysis and criticism.',
                        'type' => 'Research Tools',
                        'url' => 'https://www.jstor.org/',
                        'difficulty' => 'Advanced'
                    ];
                    break;
            }
        }
    }

    // General resources
    $resources = array_merge($resources, [
        [
            'title' => 'Open Educational Resources',
            'description' => 'Free educational materials from universities worldwide.',
            'type' => 'Resource Library',
            'url' => 'https://www.oercommons.org/',
            'difficulty' => 'All Levels'
        ],
        [
            'title' => 'Career Guidance Portal',
            'description' => 'Career counseling and job market insights.',
            'type' => 'Career Portal',
            'url' => 'https://www.careers360.com/',
            'difficulty' => 'All Levels'
        ]
    ]);

    return $resources;
}

// Generate recommendations
$career_paths = generateCareerPathRecommendations($roll_number, $conn);
$courses = generateCourseRecommendations($roll_number, $conn);
$resources = generateResourceRecommendations($roll_number, $conn);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Integration - ShikshaSetu</title>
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

        .section {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .section-title {
            font-size: 1.8rem;
            color: #1e3c72;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #3498db;
            padding-bottom: 0.5rem;
        }

        .certificates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1rem;
        }

        .certificate-card {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }

        .certificate-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .certificate-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .certificate-icon {
            font-size: 2rem;
            color: #3498db;
        }

        .certificate-title {
            font-size: 1.1rem;
            font-weight: bold;
            color: #1e3c72;
        }

        .certificate-meta {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 0.5rem;
        }

        .certificate-grade {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: #e8f5e8;
            color: #27ae60;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .career-paths {
            display: grid;
            gap: 1.5rem;
        }

        .career-card {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }

        .career-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .career-title {
            font-size: 1.3rem;
            color: #1e3c72;
            margin-bottom: 0.5rem;
        }

        .career-description {
            color: #555;
            margin-bottom: 1rem;
            line-height: 1.6;
        }

        .career-relevance {
            font-size: 0.9rem;
            color: #27ae60;
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .career-details h4 {
            font-size: 1rem;
            color: #1e3c72;
            margin-bottom: 0.5rem;
        }

        .career-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .career-item {
            background: #f0f8ff;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            color: #1e3c72;
        }

        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 1rem;
        }

        .course-card {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }

        .course-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .course-title {
            font-size: 1.1rem;
            color: #1e3c72;
            margin-bottom: 0.5rem;
        }

        .course-description {
            color: #555;
            margin-bottom: 1rem;
            line-height: 1.5;
        }

        .course-meta {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 1rem;
        }

        .course-platform {
            background: #667eea;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .course-link {
            display: inline-block;
            padding: 0.5rem 1rem;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 0.9rem;
            transition: transform 0.3s ease;
        }

        .course-link:hover {
            transform: translateY(-2px);
        }

        .resources-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1rem;
        }

        .resource-card {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }

        .resource-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .resource-title {
            font-size: 1.1rem;
            color: #1e3c72;
            margin-bottom: 0.5rem;
        }

        .resource-description {
            color: #555;
            margin-bottom: 1rem;
            line-height: 1.5;
        }

        .resource-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.9rem;
        }

        .resource-type {
            background: #f39c12;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .resource-link {
            color: #3498db;
            text-decoration: none;
            font-weight: bold;
        }

        .resource-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 0 1rem;
            }

            .certificates-grid,
            .courses-grid,
            .resources-grid {
                grid-template-columns: 1fr;
            }

            .career-list {
                flex-direction: column;
            }

            .course-meta {
                flex-direction: column;
                gap: 0.5rem;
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
            <a href="certificate_fetch.php" class="nav-item active">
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
        <div class="section">
            <h1 class="section-title">📜 DigiLocker Certificate Integration</h1>
            <p style="color: #666; margin-bottom: 2rem;">
                Your certificates have been successfully fetched from DigiLocker and analyzed to provide personalized recommendations.
            </p>

            <div class="certificates-grid">
                <?php foreach ($certificates as $cert): ?>
                    <div class="certificate-card">
                        <div class="certificate-header">
                            <div class="certificate-icon">
                                <?php
                                switch($cert['type']) {
                                    case 'academic': echo '🎓'; break;
                                    case 'skill': echo '🛠️'; break;
                                    case 'achievement': echo '🏆'; break;
                                    default: echo '📄';
                                }
                                ?>
                            </div>
                            <div class="certificate-title"><?php echo htmlspecialchars($cert['name']); ?></div>
                        </div>
                        <div class="certificate-meta">
                            Issued by: <?php echo htmlspecialchars($cert['authority']); ?><br>
                            Date: <?php echo date('M d, Y', strtotime($cert['issue_date'])); ?>
                        </div>
                        <span class="certificate-grade"><?php echo htmlspecialchars($cert['grade']); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="section">
            <h1 class="section-title">🎯 AI-Powered Career Path Recommendations</h1>
            <p style="color: #666; margin-bottom: 2rem;">
                Based on your certificates, quiz performance, and academic background, here are personalized career path suggestions.
            </p>

            <div class="career-paths">
                <?php foreach ($career_paths as $career): ?>
                    <div class="career-card">
                        <h3 class="career-title"><?php echo htmlspecialchars($career['title']); ?></h3>
                        <p class="career-description"><?php echo htmlspecialchars($career['description']); ?></p>
                        <div class="career-relevance">Relevance: <?php echo round($career['relevance'] * 100); ?>%</div>

                        <div class="career-details">
                            <h4>Recommended Courses:</h4>
                            <div class="career-list">
                                <?php foreach ($career['courses'] as $course): ?>
                                    <span class="career-item"><?php echo htmlspecialchars($course); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="career-details">
                            <h4>Recommended Resources:</h4>
                            <div class="career-list">
                                <?php foreach ($career['resources'] as $resource): ?>
                                    <span class="career-item"><?php echo htmlspecialchars($resource); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="section">
            <h1 class="section-title">📚 Personalized Course Recommendations</h1>
            <p style="color: #666; margin-bottom: 2rem;">
                Courses tailored to your current skill level and career goals based on certificate analysis and quiz performance.
            </p>

            <div class="courses-grid">
                <?php foreach ($courses as $course): ?>
                    <div class="course-card">
                        <h3 class="course-title"><?php echo htmlspecialchars($course['title']); ?></h3>
                        <p class="course-description"><?php echo htmlspecialchars($course['description']); ?></p>

                        <div class="course-meta">
                            <span>Duration: <?php echo htmlspecialchars($course['duration']); ?></span>
                            <span>Level: <?php echo htmlspecialchars($course['level']); ?></span>
                        </div>

                        <span class="course-platform"><?php echo htmlspecialchars($course['platform']); ?></span>
                        <br><br>
                        <a href="<?php echo htmlspecialchars($course['url']); ?>" target="_blank" class="course-link">Enroll Now →</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="section">
            <h1 class="section-title">📖 Curated E-Resources</h1>
            <p style="color: #666; margin-bottom: 2rem;">
                Digital resources and learning materials selected based on your academic profile and performance.
            </p>

            <div class="resources-grid">
                <?php foreach ($resources as $resource): ?>
                    <div class="resource-card">
                        <h3 class="resource-title"><?php echo htmlspecialchars($resource['title']); ?></h3>
                        <p class="resource-description"><?php echo htmlspecialchars($resource['description']); ?></p>

                        <div class="resource-meta">
                            <span class="resource-type"><?php echo htmlspecialchars($resource['type']); ?></span>
                            <a href="<?php echo htmlspecialchars($resource['url']); ?>" target="_blank" class="resource-link">Access Resource →</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</body>
</html>
