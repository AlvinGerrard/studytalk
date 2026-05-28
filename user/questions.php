<?php
require_once '../config.php';

// Early voting handler (AJAX-safe): run before any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vote'])) {
    // Ensure user is logged in
    if (!is_logged_in()) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Unauthorized']);
        exit();
    }

    $answer_id = (int)$_POST['answer_id'];
    $vote_type = $_POST['vote_type'];

    // validate vote type
    if (!in_array($vote_type, ['up', 'down'])) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Invalid vote type']);
        exit();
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

if (!is_logged_in() || is_admin()) {
    redirect('../login.php');
}

$page_title = "Pertanyaan & Jawaban - StudyTalk";
include '../includes/header.php';

// Handle answer submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_answer'])) {
    $answer_content = sanitize_input($_POST['answer_content']);
    $question_id = (int)$_POST['question_id'];
    
    if (!empty($answer_content) && $question_id > 0) {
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

// Handle voting (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vote'])) {
    // Ensure user is logged in
    if (!is_logged_in()) {
        if (isset($_POST['ajax'])) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized']);
            exit();
        } else {
            redirect('../login.php');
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
        } else {
            redirect('questions.php');
        }
    }

    // Check if user already voted and get its type
    // helper for JSON error
    $json_error = function($msg, $code = 500) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode(['error' => $msg]);
        exit();
    };

    $stmt = $conn->prepare("SELECT id, vote_type FROM votes WHERE user_id = ? AND answer_id = ?");
    if (!$stmt) { if (isset($_POST['ajax'])) $json_error('Database error (prepare)', 500); }
    $stmt->bind_param("ii", $_SESSION['user_id'], $answer_id);
    $stmt->execute();
    $existing_vote = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing_vote) {
        if ($existing_vote['vote_type'] === $vote_type) {
            // Same vote clicked again -> cancel (delete) vote
            $stmt = $conn->prepare("DELETE FROM votes WHERE user_id = ? AND answer_id = ?");
            if (!$stmt) { if (isset($_POST['ajax'])) $json_error('Database error (prepare delete)', 500); }
            $stmt->bind_param("ii", $_SESSION['user_id'], $answer_id);
            $stmt->execute();
            $stmt->close();
        } else {
            // Change vote type
            $stmt = $conn->prepare("UPDATE votes SET vote_type = ? WHERE user_id = ? AND answer_id = ?");
            if (!$stmt) { if (isset($_POST['ajax'])) $json_error('Database error (prepare update)', 500); }
            $stmt->bind_param("sii", $vote_type, $_SESSION['user_id'], $answer_id);
            $stmt->execute();
            $stmt->close();
        }
    } else {
        // Insert new vote
        $stmt = $conn->prepare("INSERT INTO votes (user_id, answer_id, vote_type) VALUES (?, ?, ?)");
        if (!$stmt) { if (isset($_POST['ajax'])) $json_error('Database error (prepare insert)', 500); }
        $stmt->bind_param("iis", $_SESSION['user_id'], $answer_id, $vote_type);
        $stmt->execute();
        $stmt->close();
    }
    
    // Return updated vote counts (for AJAX)
    if (isset($_POST['ajax'])) {
        $stmt = $conn->prepare("
            SELECT 
                (SELECT COUNT(*) FROM votes WHERE answer_id = ? AND vote_type = 'up') as upvotes,
                (SELECT COUNT(*) FROM votes WHERE answer_id = ? AND vote_type = 'down') as downvotes,
                (SELECT vote_type FROM votes WHERE answer_id = ? AND user_id = ? LIMIT 1) as user_vote
        ");
        if (!$stmt) $json_error('Database error (prepare counts)', 500);
        $stmt->bind_param("iiii", $answer_id, $answer_id, $answer_id, $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        header('Content-Type: application/json');
        echo json_encode($result);
        exit();
    }
}

// Get questions with answers
$query = "
    SELECT q.id, q.title, q.content, q.created_at as question_date, u.username as question_user,
           s.name as subject_name, c.name as category_name,
           (SELECT COUNT(*) FROM answers WHERE question_id = q.id) as answer_count
    FROM questions q
    JOIN users u ON q.user_id = u.id
    JOIN subjects s ON q.subject_id = s.id
    JOIN categories c ON s.category_id = c.id
    ORDER BY q.created_at DESC
";

$questions = [];
$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $questions[] = $row;
}
$stmt->close();
?>

<div class="container-fluid">
    <div class="row">
        <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
            <div class="position-sticky pt-3">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="ask.php">
                            <i class="fas fa-plus-circle"></i> Tanyakan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="questions.php">
                            <i class="fas fa-question-circle"></i> Pertanyaan
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Pertanyaan & Jawaban</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="ask.php" class="btn btn-primary me-2">
                        <i class="fas fa-plus"></i> Tanyakan Baru
                    </a>
                    <a href="../logout.php" class="btn btn-outline-secondary">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>

            <?php if (isset($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php foreach ($questions as $question): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h5 class="mb-1">
                                    <a href="../question.php?id=<?php echo $question['id']; ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($question['title']); ?>
                                    </a>
                                </h5>
                                <small class="text-muted">
                                    Ditanyakan oleh <strong><?php echo htmlspecialchars($question['question_user']); ?></strong> 
                                    pada <?php echo date('d M Y H:i', strtotime($question['question_date'])); ?>
                                </small>
                            </div>
                            <span class="badge bg-primary"><?php echo htmlspecialchars($question['category_name'] . ' - ' . $question['subject_name']); ?></span>
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="card-text"><?php echo nl2br(htmlspecialchars(substr($question['content'], 0, 300))) . (strlen($question['content']) > 300 ? '...' : ''); ?></p>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-info"><?php echo $question['answer_count']; ?> Jawaban</span>
                                <a href="../question.php?id=<?php echo $question['id']; ?>" class="btn btn-sm btn-outline-primary ms-2">Lihat Detail</a>
                            </div>
                            <button class="btn btn-sm btn-success" data-bs-toggle="collapse" data-bs-target="#answers-<?php echo $question['id']; ?>">
                                <i class="fas fa-reply"></i> Jawab
                            </button>
                        </div>
                    </div>

                    <!-- Answer Form (Collapsible) -->
                    <div class="collapse" id="answers-<?php echo $question['id']; ?>">
                        <div class="card-body border-top">
                            <form method="POST" action="">
                                <input type="hidden" name="question_id" value="<?php echo $question['id']; ?>">
                                <div class="mb-3">
                                    <label for="answer_content_<?php echo $question['id']; ?>" class="form-label">Jawaban Anda</label>
                                    <textarea class="form-control" id="answer_content_<?php echo $question['id']; ?>" name="answer_content" rows="4" required></textarea>
                                </div>
                                <button type="submit" name="submit_answer" class="btn btn-primary">Kirim Jawaban</button>
                            </form>
                        </div>
                    </div>

                    <!-- Recent Answers -->
                    <?php
                    $stmt = $conn->prepare("
                        SELECT a.id, a.content, a.created_at, u.username,
                               (SELECT COUNT(*) FROM votes WHERE answer_id = a.id AND vote_type = 'up') as upvotes,
                               (SELECT COUNT(*) FROM votes WHERE answer_id = a.id AND vote_type = 'down') as downvotes,
                               (SELECT vote_type FROM votes WHERE answer_id = a.id AND user_id = ? LIMIT 1) as user_vote
                        FROM answers a
                        JOIN users u ON a.user_id = u.id
                        WHERE a.question_id = ?
                        ORDER BY (upvotes - downvotes) DESC, a.created_at DESC
                        LIMIT 3
                    ");
                    $stmt->bind_param("ii", $_SESSION['user_id'], $question['id']);
                    $stmt->execute();
                    $answers = $stmt->get_result();
                    $stmt->close();
                    
                    if ($answers->num_rows > 0):
                    ?>
                        <div class="card-footer">
                            <h6>Jawaban Terbaik:</h6>
                            <?php while ($answer = $answers->fetch_assoc()): ?>
                                <div class="border rounded p-3 mb-2 bg-light">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <p class="mb-1"><?php echo nl2br(htmlspecialchars(substr($answer['content'], 0, 200))) . (strlen($answer['content']) > 200 ? '...' : ''); ?></p>
                                            <small class="text-muted">
                                                Oleh <strong><?php echo htmlspecialchars($answer['username']); ?></strong> 
                                                pada <?php echo date('d M Y H:i', strtotime($answer['created_at'])); ?>
                                            </small>
                                        </div>
                                        <div class="vote-buttons ms-3">
                                            <div class="btn-group-vertical btn-group-sm">
                                                <button class="btn <?php echo ($answer['user_vote'] === 'up') ? 'btn-success' : 'btn-outline-success'; ?> vote-btn" data-answer-id="<?php echo $answer['id']; ?>" data-vote-type="up">
                                                    <i class="fas fa-thumbs-up"></i> <span class="vote-count"><?php echo $answer['upvotes']; ?></span>
                                                </button>
                                                <button class="btn <?php echo ($answer['user_vote'] === 'down') ? 'btn-danger' : 'btn-outline-danger'; ?> vote-btn" data-answer-id="<?php echo $answer['id']; ?>" data-vote-type="down">
                                                    <i class="fas fa-thumbs-down"></i> <span class="vote-count"><?php echo $answer['downvotes']; ?></span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                            <?php if ($question['answer_count'] > 3): ?>
                                <div class="text-center">
                                    <a href="../question.php?id=<?php echo $question['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                        Lihat <?php echo $question['answer_count'] - 3; ?> Jawaban Lainnya
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <?php if (empty($questions)): ?>
                <div class="text-center mt-5">
                    <i class="fas fa-question-circle fa-3x text-muted mb-3"></i>
                    <h4>Belum ada pertanyaan</h4>
                    <p class="text-muted">Jadilah yang pertama bertanya!</p>
                    <a href="ask.php" class="btn btn-primary">Tanyakan Sekarang</a>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle voting
    document.querySelectorAll('.vote-btn').forEach(button => {
        button.addEventListener('click', function() {
            const answerId = this.getAttribute('data-answer-id');
            const voteType = this.getAttribute('data-vote-type');
            const countSpan = this.querySelector('.vote-count');
            
            // Send AJAX request
            fetch('questions.php', {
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
                if (data.error) {
                    alert(data.error);
                    return;
                }
                // Update vote counts
                const upCount = document.querySelector(`[data-answer-id="${answerId}"][data-vote-type="up"] .vote-count`);
                const downCount = document.querySelector(`[data-answer-id="${answerId}"][data-vote-type="down"] .vote-count`);
                const upBtn = document.querySelector(`[data-answer-id="${answerId}"][data-vote-type="up"]`);
                const downBtn = document.querySelector(`[data-answer-id="${answerId}"][data-vote-type="down"]`);

                if (upCount) upCount.textContent = data.upvotes;
                if (downCount) downCount.textContent = data.downvotes;

                // Update button active state based on current user vote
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
                console.error('Error:', error);
                const msg = (error && error.message) ? error.message : 'Terjadi kesalahan saat memvote. Silakan coba lagi.';
                alert(msg);
            });
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
