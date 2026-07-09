<?php
/**
 * Admin Panel - Manage Quizzes
 */

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/SecurityHelper.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Category.php';
require_once __DIR__ . '/../classes/PDFQuiz.php';

use Classes\Auth;
use Classes\Category;
use Classes\QuizService;
use Classes\Database;
use Classes\Security;
use Classes\SecurityHelper;

Auth::requireRole(['admin', 'teacher']);
SecurityHelper::checkAdminCsrf();

$user = Auth::getCurrentUser();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create_quiz';

    if ($action === 'create_quiz') {
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $timer = (int)($_POST['timer_minutes'] ?? 10);
        $negative_marking = (float)($_POST['negative_marking_value'] ?? 0.00);
        $category_id = $_POST['category_id'] ?? null;

        if (empty($title) || empty($slug)) {
            $error = 'Quiz Title and Slug are required.';
        } else {
            try {
                $db = Database::getInstance();
                $stmt = $db->prepare("INSERT INTO quizzes (title, slug, timer_minutes, negative_marking_value, category_id) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$title, $slug, $timer, $negative_marking, $category_id ?: null]);
                $success = 'Quiz created successfully!';
            } catch (\Exception $e) {
                $error = 'Error occurred: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'add_question') {
        $quiz_id = (int)$_POST['quiz_id'];
        $question_text = trim($_POST['question_text'] ?? '');
        $opt_a = trim($_POST['option_a'] ?? '');
        $opt_b = trim($_POST['option_b'] ?? '');
        $opt_c = trim($_POST['option_c'] ?? '');
        $opt_d = trim($_POST['option_d'] ?? '');
        $correct = $_POST['correct_option'] ?? 'A';
        $explanation = trim($_POST['explanation'] ?? '');

        if (empty($question_text) || empty($opt_a) || empty($opt_b)) {
            $error = 'Question Text and Options A and B are required.';
        } else {
            try {
                $db = Database::getInstance();
                $stmt = $db->prepare("INSERT INTO quiz_questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$quiz_id, $question_text, $opt_a, $opt_b, $opt_c, $opt_d, $correct, $explanation]);
                $success = 'Question added successfully!';
            } catch (\Exception $e) {
                $error = 'Error adding question: ' . $e->getMessage();
            }
        }
    }
}

$quizzes = QuizService::getAll();
$categories = Category::getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Quizzes - Courses BD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="col-md-9 col-lg-10 px-md-4 py-4">
            <h1 class="h3 fw-bold mb-3">Manage Interactive Quizzes & MCQs</h1>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-5 mb-4">
                    <div class="card p-4 shadow-sm border-0 mb-4">
                        <h5 class="fw-bold mb-3">Create Quiz</h5>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo Security::csrfToken(); ?>">
                            <input type="hidden" name="action" value="create_quiz">
                            <div class="mb-3">
                                <label class="form-label">Quiz Title</label>
                                <input type="text" name="title" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Slug</label>
                                <input type="text" name="slug" class="form-control" placeholder="quiz-slug" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Timer (Minutes)</label>
                                <input type="number" name="timer_minutes" class="form-control" value="10" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Negative Marking Value</label>
                                <input type="number" step="0.01" name="negative_marking_value" class="form-control" value="0.25">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Create Quiz</button>
                        </form>
                    </div>

                    <div class="card p-4 shadow-sm border-0">
                        <h5 class="fw-bold mb-3">Add Question to Quiz</h5>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo Security::csrfToken(); ?>">
                            <input type="hidden" name="action" value="add_question">
                            <div class="mb-3">
                                <label class="form-label">Select Quiz</label>
                                <select name="quiz_id" class="form-select" required>
                                    <?php foreach ($quizzes as $qz): ?>
                                        <option value="<?php echo $qz['id']; ?>"><?php echo htmlspecialchars($qz['title']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Question Text</label>
                                <textarea name="question_text" class="form-control" rows="2" required></textarea>
                            </div>
                            <div class="row">
                                <div class="col-6 mb-2">
                                    <label class="form-label small">Option A</label>
                                    <input type="text" name="option_a" class="form-control" required>
                                </div>
                                <div class="col-6 mb-2">
                                    <label class="form-label small">Option B</label>
                                    <input type="text" name="option_b" class="form-control" required>
                                </div>
                                <div class="col-6 mb-2">
                                    <label class="form-label small">Option C</label>
                                    <input type="text" name="option_c" class="form-control" required>
                                </div>
                                <div class="col-6 mb-2">
                                    <label class="form-label small">Option D</label>
                                    <input type="text" name="option_d" class="form-control" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Correct Option</label>
                                <select name="correct_option" class="form-select">
                                    <option value="A">Option A</option>
                                    <option value="B">Option B</option>
                                    <option value="C">Option C</option>
                                    <option value="D">Option D</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Explanation</label>
                                <textarea name="explanation" class="form-control" rows="2"></textarea>
                            </div>
                            <button type="submit" class="btn btn-success w-100">Add Question</button>
                        </form>
                    </div>
                </div>

                <div class="col-md-7">
                    <div class="card p-4 shadow-sm border-0">
                        <h5 class="fw-bold mb-3">All Live Quizzes</h5>
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Quiz Title</th>
                                    <th>Timer</th>
                                    <th>Negative Marking</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($quizzes as $qz): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($qz['title']); ?></td>
                                        <td><code><?php echo (int)$qz['timer_minutes']; ?> Min</code></td>
                                        <td><code><?php echo htmlspecialchars($qz['negative_marking_value']); ?></code></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>
