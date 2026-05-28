<?php
require_once 'config.php';

$page_title = "Kategori Mata Pelajaran - StudyTalk";
include 'includes/header.php';

// Get all categories with subject counts
$categories = [];
$stmt = $conn->prepare("
    SELECT c.*, COUNT(s.id) as subject_count
    FROM categories c
    LEFT JOIN subjects s ON c.id = s.category_id
    GROUP BY c.id
    ORDER BY c.name
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}
$stmt->close();
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1>Kategori Mata Pelajaran</h1>
                    <p class="text-muted">Jelajahi pertanyaan berdasarkan kategori mata pelajaran</p>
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

            <div class="row">
                <?php foreach ($categories as $category): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100 shadow-sm">
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title">
                                    <i class="fas fa-folder-open text-primary me-2"></i>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </h5>
                                <p class="card-text flex-grow-1"><?php echo htmlspecialchars($category['description']); ?></p>
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <span class="badge bg-info">
                                        <i class="fas fa-book me-1"></i>
                                        <?php echo $category['subject_count']; ?> Mata Pelajaran
                                    </span>
                                    <a href="subjects.php?category=<?php echo $category['id']; ?>" class="btn btn-primary btn-sm">
                                        Jelajahi <i class="fas fa-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Statistics -->
            <div class="row mt-5">
                <div class="col-md-12">
                    <div class="card bg-light">
                        <div class="card-body text-center">
                            <h4>Statistik StudyTalk</h4>
                            <div class="row mt-3">
                                <div class="col-md-3">
                                    <h3 class="text-primary">
                                        <?php
                                        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM categories");
                                        $stmt->execute();
                                        echo $stmt->get_result()->fetch_assoc()['count'];
                                        $stmt->close();
                                        ?>
                                    </h3>
                                    <small class="text-muted">Kategori</small>
                                </div>
                                <div class="col-md-3">
                                    <h3 class="text-success">
                                        <?php
                                        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM subjects");
                                        $stmt->execute();
                                        echo $stmt->get_result()->fetch_assoc()['count'];
                                        $stmt->close();
                                        ?>
                                    </h3>
                                    <small class="text-muted">Mata Pelajaran</small>
                                </div>
                                <div class="col-md-3">
                                    <h3 class="text-info">
                                        <?php
                                        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM questions");
                                        $stmt->execute();
                                        echo $stmt->get_result()->fetch_assoc()['count'];
                                        $stmt->close();
                                        ?>
                                    </h3>
                                    <small class="text-muted">Pertanyaan</small>
                                </div>
                                <div class="col-md-3">
                                    <h3 class="text-warning">
                                        <?php
                                        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM answers");
                                        $stmt->execute();
                                        echo $stmt->get_result()->fetch_assoc()['count'];
                                        $stmt->close();
                                        ?>
                                    </h3>
                                    <small class="text-muted">Jawaban</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
