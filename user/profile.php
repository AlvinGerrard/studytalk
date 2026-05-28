<?php
require_once '../config.php';

if (!is_logged_in() || is_admin()) {
    redirect('../login.php');
}

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : $_SESSION['user_id'];
$is_own_profile = ($user_id === $_SESSION['user_id']);

// Get user info
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Pengguna tidak ditemukan.</div></div>";
    include '../includes/footer.php';
    exit();
}

$page_title = "Profil " . htmlspecialchars($user['username']) . " - StudyTalk";
include '../includes/header.php';

// Get user statistics
$stats = [];
$stmt = $conn->prepare("SELECT 
    (SELECT COUNT(*) FROM questions WHERE user_id = ?) as question_count,
    (SELECT COUNT(*) FROM answers WHERE user_id = ?) as answer_count,
    (SELECT COUNT(*) FROM votes v JOIN answers a ON v.answer_id = a.id WHERE a.user_id = ? AND v.vote_type = 'up') as upvotes_received
");
$stmt->bind_param("iii", $user_id, $user_id, $user_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get recent questions
$recent_questions = [];
$stmt = $conn->prepare("
    SELECT q.id, q.title, q.created_at, s.name as subject_name,
           (SELECT COUNT(*) FROM answers WHERE question_id = q.id) as answer_count
    FROM questions q
    JOIN subjects s ON q.subject_id = s.id
    WHERE q.user_id = ?
    ORDER BY q.created_at DESC
    LIMIT 5
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recent_questions[] = $row;
}
$stmt->close();

// Get recent answers
$recent_answers = [];
$stmt = $conn->prepare("
    SELECT a.id, a.content, a.created_at, q.title as question_title,
           (SELECT COUNT(*) FROM votes WHERE answer_id = a.id AND vote_type = 'up') as upvotes
    FROM answers a
    JOIN questions q ON a.question_id = q.id
    WHERE a.user_id = ?
    ORDER BY a.created_at DESC
    LIMIT 5
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recent_answers[] = $row;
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
                        <a class="nav-link" href="questions.php">
                            <i class="fas fa-question-circle"></i> Pertanyaan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="answers.php">
                            <i class="fas fa-reply"></i> Jawaban Saya
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="profile.php">
                            <i class="fas fa-user"></i> Profil
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Profil <?php echo htmlspecialchars($user['username']); ?></h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <?php if ($is_own_profile): ?>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                            <i class="fas fa-edit"></i> Edit Profil
                        </button>
                    <?php endif; ?>
                    <a href="../logout.php" class="btn btn-outline-secondary ms-2">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>

            <!-- Profile Header -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-2 text-center">
                            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px; font-size: 2rem;">
                                <i class="fas fa-user"></i>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h3><?php echo htmlspecialchars($user['username']); ?></h3>
                            <p class="text-muted mb-1"><?php echo htmlspecialchars($user['email']); ?></p>
                            <p class="mb-0">
                                <span class="badge bg-secondary">Bergabung <?php echo date('M Y', strtotime($user['created_at'])); ?></span>
                            </p>
                        </div>
                        <div class="col-md-4">
                            <div class="row text-center">
                                <div class="col-4">
                                    <h4 class="text-primary mb-0"><?php echo $stats['question_count']; ?></h4>
                                    <small class="text-muted">Pertanyaan</small>
                                </div>
                                <div class="col-4">
                                    <h4 class="text-success mb-0"><?php echo $stats['answer_count']; ?></h4>
                                    <small class="text-muted">Jawaban</small>
                                </div>
                                <div class="col-4">
                                    <h4 class="text-warning mb-0"><?php echo $stats['upvotes_received']; ?></h4>
                                    <small class="text-muted">Upvotes</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Recent Questions -->
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Pertanyaan Terbaru</h5>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recent_questions)): ?>
                                <?php foreach ($recent_questions as $question): ?>
                                    <div class="mb-3 pb-3 border-bottom">
                                        <h6>
                                            <a href="../question.php?id=<?php echo $question['id']; ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars($question['title']); ?>
                                            </a>
                                        </h6>
                                        <small class="text-muted">
                                            <i class="fas fa-book me-1"></i><?php echo htmlspecialchars($question['subject_name']); ?> •
                                            <i class="fas fa-reply me-1"></i><?php echo $question['answer_count']; ?> jawaban •
                                            <?php echo date('d M Y', strtotime($question['created_at'])); ?>
                                        </small>
                                    </div>
                                <?php endforeach; ?>
                                <div class="text-center">
                                    <a href="questions.php" class="btn btn-sm btn-outline-primary">Lihat Semua Pertanyaan</a>
                                </div>
                            <?php else: ?>
                                <p class="text-muted mb-0">Belum ada pertanyaan.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Recent Answers -->
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Jawaban Terbaru</h5>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recent_answers)): ?>
                                <?php foreach ($recent_answers as $answer): ?>
                                    <div class="mb-3 pb-3 border-bottom">
                                        <p class="mb-1">
                                            <a href="../question.php?id=<?php echo $answer['id']; ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars(substr($answer['content'], 0, 100)) . (strlen($answer['content']) > 100 ? '...' : ''); ?>
                                            </a>
                                        </p>
                                        <small class="text-muted">
                                            Pada pertanyaan: <?php echo htmlspecialchars(substr($answer['question_title'], 0, 50)) . (strlen($answer['question_title']) > 50 ? '...' : ''); ?>
                                            <br>
                                            <i class="fas fa-thumbs-up me-1"></i><?php echo $answer['upvotes']; ?> upvotes •
                                            <?php echo date('d M Y', strtotime($answer['created_at'])); ?>
                                        </small>
                                    </div>
                                <?php endforeach; ?>
                                <div class="text-center">
                                    <a href="answers.php" class="btn btn-sm btn-outline-primary">Lihat Semua Jawaban</a>
                                </div>
                            <?php else: ?>
                                <p class="text-muted mb-0">Belum ada jawaban.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Activity Timeline -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0">Aktivitas Terbaru</h5>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        <?php
                        $activities = [];
                        
                        // Get recent questions
                        foreach ($recent_questions as $q) {
                            $activities[] = [
                                'type' => 'question',
                                'date' => $q['created_at'],
                                'content' => 'Bertanya: ' . htmlspecialchars(substr($q['title'], 0, 50)) . (strlen($q['title']) > 50 ? '...' : ''),
                                'link' => "../question.php?id=" . $q['id']
                            ];
                        }
                        
                        // Get recent answers
                        foreach ($recent_answers as $a) {
                            $activities[] = [
                                'type' => 'answer',
                                'date' => $a['created_at'],
                                'content' => 'Menjawab: ' . htmlspecialchars(substr($a['question_title'], 0, 50)) . (strlen($a['question_title']) > 50 ? '...' : ''),
                                'link' => "../question.php?id=" . $a['id']
                            ];
                        }
                        
                        // Sort by date
                        usort($activities, function($a, $b) {
                            return strtotime($b['date']) - strtotime($a['date']);
                        });
                        
                        $activities = array_slice($activities, 0, 10);
                        
                        if (!empty($activities)):
                            foreach ($activities as $activity):
                        ?>
                            <div class="timeline-item mb-3">
                                <div class="timeline-marker bg-<?php echo $activity['type'] === 'question' ? 'primary' : 'success'; ?>">
                                    <i class="fas fa-<?php echo $activity['type'] === 'question' ? 'question' : 'reply'; ?>"></i>
                                </div>
                                <div class="timeline-content">
                                    <p class="mb-1">
                                        <a href="<?php echo $activity['link']; ?>" class="text-decoration-none">
                                            <?php echo $activity['content']; ?>
                                        </a>
                                    </p>
                                    <small class="text-muted"><?php echo date('d M Y H:i', strtotime($activity['date'])); ?></small>
                                </div>
                            </div>
                        <?php 
                            endforeach;
                        else:
                        ?>
                            <p class="text-muted mb-0">Belum ada aktivitas.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Edit Profile Modal -->
<?php if ($is_own_profile): ?>
<div class="modal fade" id="editProfileModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Profil</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="edit_username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="edit_username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="edit_email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary">Update Profil</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline-item {
    position: relative;
    margin-left: 30px;
    padding-bottom: 20px;
}

.timeline-marker {
    position: absolute;
    left: -45px;
    top: 0;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
}

.timeline-content {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    border-left: 3px solid #007bff;
}
</style>

<?php include '../includes/footer.php'; ?>
