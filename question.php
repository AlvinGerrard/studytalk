<?php
require_once 'config.php';

// Early voting handler (AJAX-safe): respond with JSON before any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vote'])) {
    // Ensure user is logged in
    if (!is_logged_in()) {
        if (isset($_POST['ajax'])) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized']);
            exit();
        } else {
            redirect('login.php');
        }
    }

    $answer_id = (int)$_POST['answer_id'];
    $vote_type = $_POST['vote_type'];

    // validate vote type
    if (!in_array($vote_type, ['up', 'down'])) {
        if (isset($_POST['ajax'])) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Invalid vote type']);
            exit();
        }
        redirect("question.php?id=" . (isset($_GET['id']) ? (int)$_GET['id'] : 0));
    }

    $json_error = function($msg, $code = 500) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode(['error' => $msg]);
        exit();
    };

    $stmt = $conn->prepare("SELECT id, vote_type FROM votes WHERE user_id = ? AND answer_id = ?");
    if (!$stmt) $json_error('Database error (prepare)');
    $stmt->bind_param("ii", $_SESSION['user_id'], $answer_id);
    $stmt->execute();
    $existing_vote = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing_vote) {
        if ($existing_vote['vote_type'] === $vote_type) {
            $stmt = $conn->prepare("DELETE FROM votes WHERE user_id = ? AND answer_id = ?");
            if (!$stmt) $json_error('Database error (prepare delete)');
            $stmt->bind_param("ii", $_SESSION['user_id'], $answer_id);
            $stmt->execute();
            $stmt->close();
        } else {
            $stmt = $conn->prepare("UPDATE votes SET vote_type = ? WHERE user_id = ? AND answer_id = ?");
            if (!$stmt) $json_error('Database error (prepare update)');
            $stmt->bind_param("sii", $vote_type, $_SESSION['user_id'], $answer_id);
            $stmt->execute();
            $stmt->close();
        }
    } else {
        $stmt = $conn->prepare("INSERT INTO votes (user_id, answer_id, vote_type) VALUES (?, ?, ?)");
        if (!$stmt) $json_error('Database error (prepare insert)');
        $stmt->bind_param("iis", $_SESSION['user_id'], $answer_id, $vote_type);
        $stmt->execute();
        $stmt->close();
    }

    // Return updated vote counts and user_vote
    $stmt = $conn->prepare("SELECT (SELECT COUNT(*) FROM votes WHERE answer_id = ? AND vote_type = 'up') as upvotes, (SELECT COUNT(*) FROM votes WHERE answer_id = ? AND vote_type = 'down') as downvotes, (SELECT vote_type FROM votes WHERE answer_id = ? AND user_id = ? LIMIT 1) as user_vote");
    if (!$stmt) $json_error('Database error (prepare counts)');
    $stmt->bind_param("iiii", $answer_id, $answer_id, $answer_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    header('Content-Type: application/json');
    echo json_encode($result);
    exit();
}

$question_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($question_id <= 0) {
    redirect('index.php');
}

$page_title = "Detail Pertanyaan - StudyTalk";
include 'includes/header.php';

// Get question details
$stmt = $conn->prepare("
    SELECT q.*, u.username, s.name as subject_name, s.category_id as category_id, c.name as category_name
    FROM questions q
    JOIN users u ON q.user_id = u.id
    JOIN subjects s ON q.subject_id = s.id
    JOIN categories c ON s.category_id = c.id
    WHERE q.id = ?
");
$stmt->bind_param("i", $question_id);
$stmt->execute();
$question = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$question) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Pertanyaan tidak ditemukan.</div></div>";
    include 'includes/footer.php';
    exit();
}

// Handle answer submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_answer']) && is_logged_in()) {
    $answer_content = sanitize_input($_POST['answer_content']);
    
    if (!empty($answer_content)) {
        $stmt = $conn->prepare("INSERT INTO answers (content, user_id, question_id) VALUES (?, ?, ?)");
        $stmt->bind_param("sii", $answer_content, $_SESSION['user_id'], $question_id);
        if ($stmt->execute()) {
            $success_message = "Jawaban berhasil dikirim!";
        } else {
            $error_message = "Gagal mengirim jawaban.";
        }
        $stmt->close();
    } else {
        $error_message = "Jawaban tidak boleh kosong.";
    }
}

// Get answers
$user_id = is_logged_in() ? $_SESSION['user_id'] : -1;
$stmt = $conn->prepare("
    SELECT a.*, u.username,
           (SELECT COUNT(*) FROM votes WHERE answer_id = a.id AND vote_type = 'up') as upvotes,
           (SELECT COUNT(*) FROM votes WHERE answer_id = a.id AND vote_type = 'down') as downvotes,
           (SELECT vote_type FROM votes WHERE answer_id = a.id AND user_id = ? LIMIT 1) as user_vote
    FROM answers a
    JOIN users u ON a.user_id = u.id
    WHERE a.question_id = ?
    ORDER BY (upvotes - downvotes) DESC, a.created_at ASC
");
$stmt->bind_param("ii", $user_id, $question_id);
$stmt->execute();
$answers = $stmt->get_result();
$stmt->close();

// Voting handled above (AJAX-safe)
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-8">
            <!-- Question -->
            <div class="card mb-4">
                <div class="card-header">
                    <h4 class="mb-0"><?php echo htmlspecialchars($question['title']); ?></h4>
                </div>
                <div class="card-body">
                    <p class="card-text"><?php echo nl2br(htmlspecialchars($question['content'])); ?></p>
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted">
                            Ditanyakan oleh <strong><?php echo htmlspecialchars($question['username']); ?></strong> pada <?php echo date('d M Y H:i', strtotime($question['created_at'])); ?>
                        </small>
                        <span class="badge bg-primary"><?php echo htmlspecialchars($question['category_name'] . ' - ' . $question['subject_name']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Answers -->
            <h5 class="mb-3"><?php echo $answers->num_rows; ?> Jawaban</h5>
            
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <?php if ($answers->num_rows > 0): ?>
                <?php while ($answer = $answers->fetch_assoc()): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <p class="card-text"><?php echo nl2br(htmlspecialchars($answer['content'])); ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    Dijawab oleh <strong><?php echo htmlspecialchars($answer['username']); ?></strong> pada <?php echo date('d M Y H:i', strtotime($answer['created_at'])); ?>
                                </small>
                                <div class="vote-buttons">
                                    <?php if (is_logged_in()): ?>
                                        <form method="POST" class="d-inline vote-form">
                                            <input type="hidden" name="answer_id" value="<?php echo $answer['id']; ?>">
                                            <input type="hidden" name="vote_type" value="up">
                                            <button type="button" name="vote" class="btn btn-sm <?php echo ($answer['user_vote'] === 'up') ? 'btn-success' : 'btn-outline-success'; ?> vote-btn me-1" data-answer-id="<?php echo $answer['id']; ?>" data-vote-type="up">
                                                <i class="fas fa-thumbs-up"></i> <span class="vote-count"><?php echo $answer['upvotes']; ?></span>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline vote-form">
                                            <input type="hidden" name="answer_id" value="<?php echo $answer['id']; ?>">
                                            <input type="hidden" name="vote_type" value="down">
                                            <button type="button" name="vote" class="btn btn-sm <?php echo ($answer['user_vote'] === 'down') ? 'btn-danger' : 'btn-outline-danger'; ?> vote-btn" data-answer-id="<?php echo $answer['id']; ?>" data-vote-type="down">
                                                <i class="fas fa-thumbs-down"></i> <span class="vote-count"><?php echo $answer['downvotes']; ?></span>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">
                                            <i class="fas fa-thumbs-up"></i> <?php echo $answer['upvotes']; ?>
                                            <i class="fas fa-thumbs-down ms-2"></i> <?php echo $answer['downvotes']; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="alert alert-info">
                    <h6>Belum ada jawaban</h6>
                    <p>Jadilah yang pertama menjawab pertanyaan ini!</p>
                </div>
            <?php endif; ?>

            <!-- Answer Form -->
            <?php if (is_logged_in()): ?>
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Berikan Jawaban</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="answer_content" class="form-label">Jawaban Anda</label>
                                <textarea class="form-control" id="answer_content" name="answer_content" rows="4" required></textarea>
                            </div>
                            <button type="submit" name="submit_answer" class="btn btn-primary">Kirim Jawaban</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning">
                    <h6>Login untuk menjawab</h6>
                    <p>Anda perlu <a href="login.php">masuk</a> atau <a href="register.php">mendaftar</a> untuk memberikan jawaban.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar -->
        <div class="col-md-4">
            <!-- Related Questions -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">Pertanyaan Terkait</h5>
                </div>
                <div class="list-group list-group-flush">
                    <?php
                    $stmt = $conn->prepare("
                        SELECT id, title 
                        FROM questions 
                        WHERE subject_id = ? AND id != ? 
                        ORDER BY created_at DESC LIMIT 5
                    ");
                    $stmt->bind_param("ii", $question['subject_id'], $question_id);
                    $stmt->execute();
                    $related_questions = $stmt->get_result();
                    $stmt->close();
                    
                    if ($related_questions->num_rows > 0) {
                        while ($related = $related_questions->fetch_assoc()) {
                            echo "<a href='question.php?id=" . $related['id'] . "' class='list-group-item list-group-item-action'>";
                            echo htmlspecialchars(substr($related['title'], 0, 50)) . (strlen($related['title']) > 50 ? '...' : '');
                            echo "</a>";
                        }
                    } else {
                        echo "<div class='list-group-item'>Tidak ada pertanyaan terkait</div>";
                    }
                    ?>
                </div>
            </div>

            <!-- Subject Info -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Info Mata Pelajaran</h5>
                </div>
                <div class="card-body">
                    <h6><?php echo htmlspecialchars($question['subject_name']); ?></h6>
                    <p class="mb-1"><strong>Kategori:</strong> <?php echo htmlspecialchars($question['category_name']); ?></p>
                    <a href="index.php?category=<?php echo $question['category_id']; ?>" class="btn btn-sm btn-outline-primary">Lihat Semua Pertanyaan</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.vote-btn').forEach(button => {
        button.addEventListener('click', function() {
            const answerId = this.getAttribute('data-answer-id');
            const voteType = this.getAttribute('data-vote-type');

            fetch('question.php?id=<?php echo $question_id; ?>', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'Accept': 'application/json'
                },
                body: `vote=1&answer_id=${answerId}&vote_type=${voteType}&ajax=1`
            })
            .then(response => {
                if (!response.ok) {
                    return response.text().then(txt => { throw new Error(txt || 'Server error'); });
                }
                return response.json();
            })
            .then(data => {
                if (data.error) { alert(data.error); return; }

                const upCount = document.querySelector(`[data-answer-id="${answerId}"][data-vote-type="up"] .vote-count`);
                const downCount = document.querySelector(`[data-answer-id="${answerId}"][data-vote-type="down"] .vote-count`);
                const upBtn = document.querySelector(`[data-answer-id="${answerId}"][data-vote-type="up"]`);
                const downBtn = document.querySelector(`[data-answer-id="${answerId}"][data-vote-type="down"]`);

                if (upCount) upCount.textContent = data.upvotes;
                if (downCount) downCount.textContent = data.downvotes;

                if (data.user_vote === 'up') {
                    if (upBtn) { upBtn.classList.remove('btn-outline-success'); upBtn.classList.add('btn-success'); }
                    if (downBtn) { downBtn.classList.remove('btn-danger'); downBtn.classList.add('btn-outline-danger'); }
                } else if (data.user_vote === 'down') {
                    if (downBtn) { downBtn.classList.remove('btn-outline-danger'); downBtn.classList.add('btn-danger'); }
                    if (upBtn) { upBtn.classList.remove('btn-success'); upBtn.classList.add('btn-outline-success'); }
                } else {
                    if (upBtn) { upBtn.classList.remove('btn-success'); upBtn.classList.add('btn-outline-success'); }
                    if (downBtn) { downBtn.classList.remove('btn-danger'); downBtn.classList.add('btn-outline-danger'); }
                }
            })
            .catch(error => {
                console.error('Vote error:', error);
                const msg = (error && error.message) ? error.message : 'Terjadi kesalahan saat memvote. Silakan coba lagi.';
                alert(msg);
            });
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>
