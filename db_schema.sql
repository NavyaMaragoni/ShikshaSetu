-- Additional tables for ShikshaSetu database
-- Run this after creating the miniproject database

-- Quizzes table
CREATE TABLE IF NOT EXISTS quizzes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    subject VARCHAR(100),
    difficulty ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
    total_questions INT DEFAULT 10,
    time_limit INT DEFAULT 30, -- in minutes
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Quiz questions table
CREATE TABLE IF NOT EXISTS quiz_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quiz_id INT,
    question_text TEXT NOT NULL,
    option_a VARCHAR(255),
    option_b VARCHAR(255),
    option_c VARCHAR(255),
    option_d VARCHAR(255),
    correct_answer CHAR(1) NOT NULL, -- 'a', 'b', 'c', or 'd'
    explanation TEXT,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
);

-- Quiz attempts table
CREATE TABLE IF NOT EXISTS quiz_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_roll_number VARCHAR(50),
    quiz_id INT,
    score INT DEFAULT 0,
    total_questions INT,
    time_taken INT, -- in minutes
    completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    answers JSON, -- store user answers as JSON
    FOREIGN KEY (student_roll_number) REFERENCES students(roll_number) ON DELETE CASCADE,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
);

-- Certificates table (from DigiLocker)
CREATE TABLE IF NOT EXISTS certificates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_roll_number VARCHAR(50),
    certificate_name VARCHAR(255),
    issuing_authority VARCHAR(255),
    issue_date DATE,
    certificate_type VARCHAR(100), -- 'academic', 'skill', 'achievement'
    grade VARCHAR(10),
    document_url VARCHAR(500), -- DigiLocker document URL
    verified BOOLEAN DEFAULT FALSE,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_roll_number) REFERENCES students(roll_number) ON DELETE CASCADE
);

-- Recommendations table
CREATE TABLE IF NOT EXISTS recommendations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_roll_number VARCHAR(50),
    recommendation_type ENUM('course', 'resource', 'video') NOT NULL,
    title VARCHAR(255),
    description TEXT,
    url VARCHAR(500),
    relevance_score DECIMAL(3,2), -- 0.00 to 1.00
    based_on VARCHAR(255), -- what it's based on (quiz scores, certificates, etc.)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_roll_number) REFERENCES students(roll_number) ON DELETE CASCADE
);

-- Insert sample quiz data
INSERT INTO quizzes (title, description, subject, difficulty, total_questions, time_limit) VALUES
('Mathematics Aptitude Test', 'Test your mathematical reasoning and problem-solving skills', 'Mathematics', 'medium', 15, 30),
('Science Knowledge Quiz', 'Assess your understanding of basic science concepts', 'Science', 'easy', 10, 20),
('English Proficiency Test', 'Evaluate your English language skills', 'English', 'medium', 12, 25),
('Logical Reasoning Quiz', 'Test your logical thinking and analytical abilities', 'Logic', 'hard', 10, 35);

-- Insert sample questions for Mathematics quiz (quiz_id = 1)
INSERT INTO quiz_questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_answer, explanation) VALUES
(1, 'What is the value of π (pi) approximately?', '3.14', '3.1416', '3.14159', '3.1415926535', 'c', 'π is approximately 3.14159'),
(1, 'Solve for x: 2x + 5 = 15', '5', '10', '15', '20', 'a', 'Subtract 5 from both sides: 2x = 10, then divide by 2: x = 5'),
(1, 'What is the area of a circle with radius 7 units?', '154 square units', '153.94 square units', '150 square units', '147 square units', 'b', 'Area = πr² = 3.14159 × 49 ≈ 153.94'),
(1, 'If a triangle has angles 30°, 60°, and 90°, what type of triangle is it?', 'Equilateral', 'Isosceles', 'Scalene', 'Right-angled', 'd', 'A triangle with a 90° angle is right-angled'),
(1, 'What is 15% of 200?', '30', '25', '35', '20', 'a', '15% of 200 = (15/100) × 200 = 30');

-- Insert sample questions for Science quiz (quiz_id = 2)
INSERT INTO quiz_questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_answer, explanation) VALUES
(2, 'What is the chemical symbol for water?', 'H2O', 'CO2', 'O2', 'N2', 'a', 'Water is composed of 2 hydrogen atoms and 1 oxygen atom'),
(2, 'Which planet is known as the Red Planet?', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'b', 'Mars appears red due to iron oxide on its surface'),
(2, 'What is the powerhouse of the cell?', 'Nucleus', 'Mitochondria', 'Ribosome', 'Endoplasmic Reticulum', 'b', 'Mitochondria generate energy for the cell'),
(2, 'Which gas do plants absorb from the atmosphere?', 'Oxygen', 'Carbon Dioxide', 'Nitrogen', 'Hydrogen', 'b', 'Plants use CO2 for photosynthesis'),
(2, 'What is the boiling point of water at sea level?', '90°C', '100°C', '110°C', '120°C', 'b', 'Water boils at 100°C at standard atmospheric pressure');
