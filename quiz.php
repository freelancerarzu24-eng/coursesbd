<?php
/**
 * TIMED QUIZZES AND MCQ EXAMS ENGINE
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Category.php';
require_once __DIR__ . '/classes/PDFQuiz.php';

use Classes\Auth;
use Classes\QuizService;
use Classes\Database;

$current_user = Auth::getCurrentUser();
$quizzes = QuizService::getAll();

$quizId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$quiz = null;
$questions = [];
$leaderboard = [];

if ($quizId) {
    try {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM quizzes WHERE id = ? LIMIT 1");
        $stmt->execute([$quizId]);
        $quiz = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($quiz) {
            $questions = QuizService::getQuestions($quizId);
            $leaderboard = QuizService::getLeaderboard($quizId, 10);
        }
    } catch (\Exception $e) {}
}

$result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_quiz'])) {
    $answers = $_POST['answers'] ?? [];
    $correct_count = 0;
    $wrong_count = 0;
    $negative_rate = (float)($quiz['negative_marking_value'] ?? 0.00);

    foreach ($questions as $q) {
        $qId = $q['id'];
        $submitted = $answers[$qId] ?? '';
        if ($submitted === $q['correct_option']) {
            $correct_count++;
        } elseif (!empty($submitted)) {
            $wrong_count++;
        }
    }

    $total_q = count($questions);
    $raw_score = $correct_count - ($wrong_count * $negative_rate);
    $final_score = max(0.00, $raw_score);

    $certificate = null;
    if ($current_user) {
        $certificate = "CERT-" . strtoupper(bin2hex(random_bytes(4)));
        QuizService::saveResult([
            'user_id' => $current_user['id'],
            'quiz_id' => $quizId,
            'score' => $final_score,
            'total_questions' => $total_q,
            'correct_answers' => $correct_count,
            'wrong_answers' => $wrong_count,
            'time_taken_seconds' => 120,
            'certificate_code' => $certificate
        ]);
        $leaderboard = QuizService::getLeaderboard($quizId, 10);
    }

    $result = [
        'score' => $final_score,
        'total' => $total_q,
        'correct' => $correct_count,
        'wrong' => $wrong_count,
        'certificate' => $certificate
    ];
}

include __DIR__ . '/includes/header.php';
?>

<div class="container mb-5">
    <?php if (!$quiz): ?>
        <div class="p-4 bg-white rounded-4 shadow-sm border mb-4 glass-card text-center">
            <h1 class="fw-bold text-primary mb-2"><i class="bi bi-clock-history me-2"></i>Interactive Model Test Quiz Center</h1>
            <p class="text-muted col-lg-8 mx-auto lead">Test your readiness. Participate in our timed mock examinations featuring negative markings, correct answer explanations, and live leaderboard rankings.</p>
        </div>

        <div class="row g-4">
            <?php if (empty($quizzes)): ?>
                <div class="col">
                    <div class="card p-5 text-center glass-card shadow-sm">
                        <i class="bi bi-patch-exclamation-fill text-muted fs-1 mb-2"></i>
                        <p class="text-muted">No quizzes have been structured yet. Set some up inside the Admin Panel.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($quizzes as $qz): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card glass-card h-100 p-3">
                            <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($qz['title']); ?></h5>
                            <div class="badge bg-secondary align-self-start mb-3"><?php echo htmlspecialchars($qz['category_name'] ?? 'General Exam'); ?></div>
                            <div class="small text-muted mb-4">
                                <div><i class="bi bi-stopwatch me-1"></i>Timer: <?php echo (int)$qz['timer_minutes']; ?> Minutes</div>
                                <div><i class="bi bi-exclamation-octagon me-1"></i>Negative Penalty: <?php echo htmlspecialchars($qz['negative_marking_value']); ?></div>
                            </div>
                            <a href="/quiz.php?id=<?php echo $qz['id']; ?>" class="btn btn-primary btn-sm mt-auto">Start Model Quiz</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="card glass-card p-4 p-md-5 mb-4 shadow-sm border">
                    <h2 class="fw-bold text-primary mb-1"><?php echo htmlspecialchars($quiz['title']); ?></h2>
                    <div class="d-flex gap-3 small text-muted mb-4 border-bottom pb-3">
                        <div><i class="bi bi-stopwatch me-1"></i>Duration: <strong id="timerDisplay" class="text-danger"><?php echo (int)$quiz['timer_minutes']; ?>:00</strong></div>
                        <div><i class="bi bi-exclamation-circle me-1"></i>Penalty Rate: <?php echo htmlspecialchars($quiz['negative_marking_value']); ?> per wrong answer</div>
                    </div>

                    <?php if ($result): ?>
                        <div class="alert alert-success text-center p-4 rounded-3 border mb-4">
                            <i class="bi bi-trophy fs-1 text-warning mb-2 d-block"></i>
                            <h3 class="fw-bold text-success">Mock Exam Complete!</h3>
                            <h4 class="fw-bold my-3">Your Scaled Score: <span class="text-primary"><?php echo $result['score']; ?></span> / <?php echo $result['total']; ?></h4>
                            <div class="d-flex justify-content-center gap-4 small mt-3">
                                <div>Correct Answers: <strong class="text-success"><?php echo $result['correct']; ?></strong></div>
                                <div>Incorrect (Penalty applied): <strong class="text-danger"><?php echo $result['wrong']; ?></strong></div>
                            </div>
                            <?php if ($result['certificate']): ?>
                                <div class="mt-4 p-3 border rounded bg-white text-dark max-width-md mx-auto shadow-sm">
                                    <div class="fw-bold text-success"><i class="bi bi-patch-check-fill me-1"></i>Official Certificate Awarded!</div>
                                    <div class="small text-muted mt-1 font-monospace">Reference Code:</div>
                                    <code class="fs-5 text-primary font-monospace fw-bold"><?php echo $result['certificate']; ?></code>
                                    <div class="mt-2 text-muted small">This certificate code has been logged to your verified profile and has unlocked free premium PDFs.</div>
                                </div>
                            <?php else: ?>
                                <div class="mt-3 text-muted small"><i class="bi bi-info-circle me-1"></i>Login to earn a trackable cert code and join the leaderboard rankings!</div>
                            <?php endif; ?>
                            <a href="/quiz.php" class="btn btn-outline-primary btn-sm px-4 mt-4">Try Another Mock Exam</a>
                        </div>

                        <h5 class="fw-bold mb-3">Model Answer Key & Explanation</h5>
                        <div class="list-group list-group-flush mb-4">
                            <?php foreach ($questions as $index => $q): ?>
                                <div class="p-3 border rounded mb-3 bg-light">
                                    <div class="fw-bold small mb-2">Q<?php echo $index + 1; ?>: <?php echo htmlspecialchars($q['question_text']); ?></div>
                                    <div class="small mb-2">Correct Choice: <span class="badge bg-success">Option <?php echo htmlspecialchars($q['correct_option']); ?></span></div>
                                    <?php if (!empty($q['explanation'])): ?>
                                        <div class="small text-muted border-top pt-2 mt-2"><strong>Instructor Explanation:</strong> <?php echo htmlspecialchars($q['explanation']); ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                    <?php else: ?>
                        <form method="POST" id="quizExamForm">
                            <input type="hidden" name="submit_quiz" value="1">
                            <?php if (empty($questions)): ?>
                                <div class="alert alert-warning text-center">No questions cataloged for this model quiz yet.</div>
                            <?php else: ?>
                                <?php foreach ($questions as $index => $q): ?>
                                    <div class="mb-4 p-3 rounded border bg-light">
                                        <h6 class="fw-bold mb-3"><?php echo $index + 1; ?>. <?php echo htmlspecialchars($q['question_text']); ?></h6>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="answers[<?php echo $q['id']; ?>]" value="A" id="q<?php echo $q['id']; ?>A">
                                            <label class="form-check-label small" for="q<?php echo $q['id']; ?>A">A) <?php echo htmlspecialchars($q['option_a']); ?></label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="answers[<?php echo $q['id']; ?>]" value="B" id="q<?php echo $q['id']; ?>B">
                                            <label class="form-check-label small" for="q<?php echo $q['id']; ?>B">B) <?php echo htmlspecialchars($q['option_b']); ?></label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="answers[<?php echo $q['id']; ?>]" value="C" id="q<?php echo $q['id']; ?>C">
                                            <label class="form-check-label small" for="q<?php echo $q['id']; ?>C">C) <?php echo htmlspecialchars($q['option_c']); ?></label>
                                        </div>
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="radio" name="answers[<?php echo $q['id']; ?>]" value="D" id="q<?php echo $q['id']; ?>D">
                                            <label class="form-check-label small" for="q<?php echo $q['id']; ?>D">D) <?php echo htmlspecialchars($q['option_d']); ?></label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                <button type="submit" class="btn btn-primary px-5 py-2">Submit Quiz Answers</button>
                            <?php endif; ?>
                        </form>

                        <script>
                        document.addEventListener("DOMContentLoaded", () => {
                            let timeRemaining = <?php echo (int)$quiz['timer_minutes'] * 60; ?>;
                            const timerDisplay = document.getElementById("timerDisplay");

                            const interval = setInterval(() => {
                                timeRemaining--;
                                let minutes = Math.floor(timeRemaining / 60);
                                let seconds = timeRemaining % 60;
                                timerDisplay.textContent = `${minutes}:${seconds < 10 ? '0' : ''}${seconds}`;

                                if (timeRemaining <= 0) {
                                    clearInterval(interval);
                                    alert("Time is up! Submitting your mock examination answers automatically.");
                                    document.getElementById("quizExamForm").submit();
                                }
                            }, 1000);
                        });
                        </script>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card glass-card p-4 shadow-sm border">
                    <h5 class="fw-bold text-primary mb-3"><i class="bi bi-award-fill me-2 text-warning"></i>Leaderboard</h5>
                    <ul class="list-group list-group-flush bg-transparent">
                        <?php if (empty($leaderboard)): ?>
                            <li class="list-group-item bg-transparent text-muted small px-0">Be the first to submit answers and rank!</li>
                        <?php else: ?>
                            <?php foreach ($leaderboard as $idx => $rank): ?>
                                <li class="list-group-item bg-transparent px-0 d-flex justify-content-between align-items-center">
                                    <span><?php echo $idx + 1; ?>. <?php echo htmlspecialchars($rank['username']); ?></span>
                                    <span class="badge bg-success"><?php echo htmlspecialchars($rank['score']); ?> Pts</span>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
