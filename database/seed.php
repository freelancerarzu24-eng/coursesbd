<?php
/**
 * Database Seed Script for Courses BD
 * Fills categories, posts, pdf library, quizzes, questions, and other components with beautiful demo data.
 */

require_once __DIR__ . '/../classes/Database.php';

use Classes\Database;

try {
    $db = Database::getInstance();

    echo "Starting seeding...\n";

    // 1. Seed Categories
    $categories = [
        ['Programming', 'programming', 'bi bi-code-slash', 'Learn Python, Java, C, and core computer science.', 1, 1],
        ['Web Development', 'web-development', 'bi bi-globe', 'HTML, CSS, Bootstrap, JavaScript, Node.js and more.', 1, 2],
        ['Freelancing', 'freelancing', 'bi bi-currency-dollar', 'Upwork, Fiverr, contract bidding, and portfolio design.', 1, 3],
        ['Exam Routine', 'exam-routine', 'bi bi-calendar-event', 'Latest board exam schedules (HSC, SSC, PSC).', 1, 4],
        ['Admission Info', 'admission-info', 'bi bi-mortarboard', 'University admission tests and eligibility matrices.', 1, 5],
        ['Scholarships', 'scholarships', 'bi bi-award', 'Local and international student funding opportunities.', 1, 6],
        ['Job Circular', 'job-circular', 'bi bi-briefcase', 'Latest public/private sector circulars in Bangladesh.', 1, 7],
        ['Question Bank', 'question-bank', 'bi bi-journal-check', 'HSC/SSC Board solutions and university model questions.', 1, 8],
    ];

    $db->exec("DELETE FROM categories");
    $stmtCat = $db->prepare("INSERT INTO categories (name, slug, icon, description, is_featured, sort_order) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($categories as $cat) {
        $stmtCat->execute($cat);
    }
    echo "Categories seeded successfully.\n";

    // Retrieve category IDs
    $catMap = [];
    $res = $db->query("SELECT id, slug FROM categories")->fetchAll();
    foreach ($res as $row) {
        $catMap[$row['slug']] = $row['id'];
    }

    // 2. Ensure we have an admin user and regular users
    $db->exec("DELETE FROM users WHERE username IN ('admin', 'teacher_joe', 'student_demo')");
    $stmtUser = $db->prepare("INSERT INTO users (username, email, password, role, is_verified) VALUES (?, ?, ?, ?, 1)");

    $adminPassword = password_hash('AdminSecure2026!', PASSWORD_BCRYPT);
    $teacherPassword = password_hash('Teacher2026!', PASSWORD_BCRYPT);
    $studentPassword = password_hash('Student2026!', PASSWORD_BCRYPT);

    $stmtUser->execute(['admin', 'admin@coursesbd.com', $adminPassword, 'admin']);
    $adminId = $db->lastInsertId();

    $stmtUser->execute(['teacher_joe', 'joe@coursesbd.com', $teacherPassword, 'teacher']);
    $teacherId = $db->lastInsertId();

    $stmtUser->execute(['student_demo', 'student@coursesbd.com', $studentPassword, 'student']);
    $studentId = $db->lastInsertId();

    echo "Users seeded successfully.\n";

    // 3. Seed Posts (posts, routines, circulars, scholarships)
    $db->exec("DELETE FROM posts");
    $stmtPost = $db->prepare("INSERT INTO posts (title, slug, content, excerpt, author_id, category_id, post_type, is_featured, is_trending, is_popular, is_editors_choice, reading_time, tags) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    // Web Development Post
    $stmtPost->execute([
        'Complete Roadmap to Modern Web Development in 2026',
        'complete-roadmap-web-development-2026',
        '<h3>Introduction</h3><p>Web development has evolved at lighting speed. In 2026, understanding Glassmorphic design, semantic HTML, modern CSS layers, and progressive REST APIs is critical for any aspiring developer in Bangladesh.</p><h4>1. The Fundamentals</h4><p>Never skip semantic HTML5. It makes your site accessible and SEO optimized. Style with CSS Flexbox, Grid, and utility frameworks like Bootstrap 5 to achieve mobile-first, responsive layouts.</p>',
        'An exhaustive guide mapping out the exact skills, technologies, and methodologies needed to become a competitive Full Stack Engineer in 2026.',
        $adminId,
        $catMap['web-development'],
        'post',
        1, 1, 1, 1, 8,
        'Web Dev, Roadmap, HTML5, Bootstrap 5'
    ]);

    // Exam Routine Post
    $stmtPost->execute([
        'HSC Board Exam Routine 2026 Published',
        'hsc-board-exam-routine-2026-published',
        '<h3>HSC Routine Breakdown</h3><p>The Ministry of Education, Bangladesh, has officially released the complete examination schedule for the 2026 HSC examinations. Tests will begin on April 15, 2026, with the Bangla First Paper.</p><p>Students are advised to download the official print-ready PDF booklet from our PDF Library section below.</p>',
        'Detailed subject-by-subject schedule, timings, and guide for the 2026 Higher Secondary Certificate (HSC) board examinations.',
        $teacherId,
        $catMap['exam-routine'],
        'routine',
        1, 0, 0, 0, 3,
        'HSC, Routine, Board Exam'
    ]);

    // Job Circular Post
    $stmtPost->execute([
        'Primary School Teacher Job Circular 2026',
        'primary-school-teacher-job-circular-2026',
        '<p>The Directorate of Primary Education has published a major recruitment notification for primary school teacher posts across several divisions. This is a brilliant opportunity for graduates seeking careers in education.</p><h4>Eligibility Criteria</h4><ul><li>Age limit: 21 to 30 years</li><li>Minimum graduation degree from any approved university</li></ul>',
        'DPE Primary Teacher recruitment circular with full vacancies details, online application link, exam syllabus and prep tips.',
        $adminId,
        $catMap['job-circular'],
        'circular',
        1, 1, 0, 0, 4,
        'Job Circular, Primary Teacher, DPE'
    ]);

    // Admission Info Post
    $stmtPost->execute([
        'Dhaka University Ka Unit Admission Guide 2026',
        'du-ka-unit-admission-guide-2026',
        '<h3>DU Ka Unit Preparation</h3><p>Dhaka University Science faculty admission requirements demand high accuracy in Physics, Chemistry, Mathematics, and Biology. Our question bank contains the last 15 years solved papers.</p>',
        'University of Dhaka Ka Unit science faculty admission criteria, mark distribution, seat matrix, and strategic study tips.',
        $teacherId,
        $catMap['admission-info'],
        'post',
        0, 0, 1, 1, 5,
        'DU, Science, Admission, Question Bank'
    ]);

    // Scholarship Post
    $stmtPost->execute([
        'Commonwealth Scholarship 2026-2027 for Bangladeshi Students',
        'commonwealth-scholarship-2026-bangladesh',
        '<p>Applications are open for fully funded Commonwealth Masters and PhD Scholarships in the UK. This prestigious grant covers return airfare, full tuition fees, personal living allowance, and thesis grants.</p>',
        'Fully funded United Kingdom Commonwealth Scholarship guide for Master’s and Doctoral degrees starting September 2026.',
        $adminId,
        $catMap['scholarships'],
        'scholarship',
        1, 1, 1, 1, 6,
        'Scholarship, UK, Masters, PhD'
    ]);

    echo "Posts seeded successfully.\n";

    // 4. Seed PDF Library
    $db->exec("DELETE FROM pdf_library");
    $stmtPdf = $db->prepare("INSERT INTO pdf_library (title, slug, file_path, category_id, is_premium, downloads_count, description, tags) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmtPdf->execute([
        'HSC Mathematics Formula Sheet Booklet',
        'hsc-math-formula-sheet-booklet',
        'uploads/pdf/hsc_math_formulas.pdf',
        $catMap['question-bank'],
        0, // Free
        240,
        'Handy PDF guide compiling all essential formulas in Algebra, Calculus, Trigonometry, and Geometry for high score results.',
        'HSC Math, Formula, Cheat Sheet'
    ]);
    $stmtPdf->execute([
        'Ultimate Web Development Interview Questions & Answers',
        'ultimate-web-dev-interview-questions-answers',
        'uploads/pdf/web_dev_interview.pdf',
        $catMap['web-development'],
        1, // Premium
        580,
        'Comprehensive guide containing 150+ frequently asked interview questions on HTML5, CSS3, ES6 JavaScript, REST APIs, and PHP PDO.',
        'Web Dev, Interview, Answers, OOP PHP'
    ]);
    echo "PDF Library seeded successfully.\n";

    // 5. Seed Quiz & Questions
    $db->exec("DELETE FROM quizzes");
    $db->exec("DELETE FROM quiz_questions");

    $stmtQuiz = $db->prepare("INSERT INTO quizzes (title, slug, description, category_id, timer_minutes, negative_marking_value) VALUES (?, ?, ?, ?, ?, ?)");
    $stmtQuiz->execute([
        'Core PHP 8.3 & PDO Security Quiz',
        'core-php-83-pdo-security-quiz',
        'Evaluate your security competence on core PHP OOP development, PDO parameterized statements, CSRF tokens, and session defense structures.',
        $catMap['programming'],
        10,
        0.25
    ]);
    $quizId = $db->lastInsertId();

    $stmtQ = $db->prepare("INSERT INTO quiz_questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmtQ->execute([
        $quizId,
        'What is the principal defense mechanism against SQL Injection in modern PHP applications?',
        'Sanitizing values with htmlspecialchars()',
        'Using strip_tags() on input data',
        'Using PDO Prepared Statements with Parameterized Bindings',
        'Restricting input strings length',
        'C',
        'PDO prepared statements split the query template from the variable parameters, making SQL injection impossible as database engines treat parameters strictly as literal values.'
    ]);
    $stmtQ->execute([
        $quizId,
        'Which security header helps mitigate Cross-Site Scripting (XSS) by defining valid sources of executable script?',
        'Access-Control-Allow-Origin',
        'Content-Security-Policy (CSP)',
        'X-Frame-Options',
        'Strict-Transport-Security',
        'B',
        'Content-Security-Policy (CSP) restricts dynamic resource loading and inline execution, mitigating the potential damage of XSS vulnerabilities.'
    ]);
    $stmtQ->execute([
        $quizId,
        'What is the correct way to compare password hashes securely in PHP?',
        'Using plain text validation with == operator',
        'Using sha1() comparison',
        'Using md5() encryption checking',
        'Using password_verify() to check hashes created by password_hash()',
        'D',
        'password_verify() is specifically designed to work securely with bcrypt/argon2 hashes, preventing timing attacks and accurately verifying secure salts.'
    ]);

    echo "Quizzes & Questions seeded successfully!\n";
    echo "All seed data processed completely and successfully.\n";

} catch (Exception $e) {
    die("Seeding failed: " . $e->getMessage() . "\n");
}
