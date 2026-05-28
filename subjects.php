<?php
require_once 'config.php';

$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;

// Get category info
$category = null;
if ($category_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $category = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$category) {
    header("Location: categories.php");
    exit();
}

$page_title = "Mata Pelajaran " . htmlspecialchars($category['name']) . " - StudyTalk";
include 'includes/header.php';

// Get subjects in this category
$subjects = [];
$stmt = $conn->prepare("
    SELECT s.*, 
           (SELECT COUNT(*) FROM questions WHERE subject_id = s.id) as question_count
    FROM subjects s
    WHERE s.category_id = ?
    ORDER BY s.name
");
$stmt->bind_param("i", $category_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $subjects[] = $row;
}
$stmt->close();

// Get recent questions in this category
$recent_questions = [];
$stmt = $conn->prepare("
    SELECT q.id, q.title, q.created_at, u.username, s.name as subject_name,
           (SELECT COUNT(*) FROM answers WHERE question_id = q.id) as answer_count
    FROM questions q
    JOIN users u ON q.user_id = u.id
    JOIN subjects s ON q.subject_id = s.id
    WHERE s.category_id = ?
    ORDER BY q.created_at DESC
    LIMIT 10
");
$stmt->bind_param("i", $category_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recent_questions[] = $row;
}
$stmt->close();
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Beranda</a></li>
                    <li class="breadcrumb-item"><a href="categories.php">Kategori</a></li>
                    <li class="breadcrumb-item active"><?php echo htmlspecialchars($category['name']); ?></li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1><?php echo htmlspecialchars($category['name']); ?></h1>
                    <p class="text-muted"><?php echo htmlspecialchars($category['description']); ?></p>
                </div>
                <?php if (is_logged_in()): ?>
                    <a href="<?php echo is_admin() ? 'administrator/index.php' : 'user/index.php'; ?>" class="btn btn-outline-primary">
                        Kembali ke Dashboard
                    </a>
                <?php else: ?>
                    <div>
                        <a href="register.php" class="btn btn-primary me-2">Daftar</a>
                        <a href="login.php" class="btn btn-outline-primary">Masuk</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Subjects Grid -->
            <div class="row">
                <?php foreach ($subjects as $subject): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100 shadow-sm">
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title">
                                    <i class="fas fa-book text-success me-2"></i>
                                    <?php echo htmlspecialchars($subject['name']); ?>
                                </h5>
                                <p class="card-text flex-grow-1"><?php echo htmlspecialchars($subject['description']); ?></p>
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <span class="badge bg-info">
                                        <i class="fas fa-question-circle me-1"></i>
                                        <?php echo $subject['question_count']; ?> Pertanyaan
                                    </span>
                                    <a href="index.php?subject=<?php echo $subject['id']; ?>" class="btn btn-success btn-sm">
                                        Jelajahi <i class="fas fa-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (empty($subjects)): ?>
                <div class="text-center mt-5">
                    <i class="fas fa-book fa-3x text-muted mb-3"></i>
                    <h4>Belum ada mata pelajaran</h4>
                    <p class="text-muted">Mata pelajaran untuk kategori ini akan segera ditambahkan.</p>
                </div>
            <?php endif; ?>

            <!-- Recent Questions -->
            <?php if (!empty($recent_questions)): ?>
                <div class="row mt-5">
                    <div class="col-md-12">
                        <h3>Pertanyaan Terbaru di <?php echo htmlspecialchars($category['name']); ?></h3>
                        <div class="row">
                            <?php foreach ($recent_questions as $question): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6 class="card-title">
                                                <a href="question.php?id=<?php echo $question['id']; ?>" class="text-decoration-none">
                                                    <?php echo htmlspecialchars($question['title']); ?>
                                                </a>
                                            </h6>
                                            <p class="card-text small text-muted mb-2">
                                                <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($question['username']); ?> •
                                                <i class="fas fa-book me-1"></i><?php echo htmlspecialchars($question['subject_name']); ?> •
                                                <i class="fas fa-reply me-1"></i><?php echo $question['answer_count']; ?> jawaban
                                            </p>
                                            <small class="text-muted">
                                                <?php echo date('d M Y H:i', strtotime($question['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="text-center mt-3">
                            <a href="index.php?category=<?php echo $category_id; ?>" class="btn btn-outline-primary">
                                Lihat Semua Pertanyaan di <?php echo htmlspecialchars($category['name']); ?>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
