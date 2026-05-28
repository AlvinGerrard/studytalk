<?php
require_once 'config.php';

$page_title = "StudyTalk - Sistem Tanya Jawab Mata Pelajaran";
include 'includes/header.php';

// Handle search
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$subject_filter = isset($_GET['subject']) ? (int)$_GET['subject'] : 0;

// Get categories for filter
$categories = [];
$stmt = $conn->prepare("SELECT id, name FROM categories ORDER BY name");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}
$stmt->close();

// Get subjects for filter
$subjects = [];
if ($category_filter > 0) {
    $stmt = $conn->prepare("SELECT id, name FROM subjects WHERE category_id = ? ORDER BY name");
    $stmt->bind_param("i", $category_filter);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }
    $stmt->close();
}

// Build query for questions
$query = "
    SELECT q.id, q.title, q.content, q.created_at, u.username, s.name as subject_name, c.name as category_name
    FROM questions q
    JOIN users u ON q.user_id = u.id
    JOIN subjects s ON q.subject_id = s.id
    JOIN categories c ON s.category_id = c.id
    WHERE 1=1
";

$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (q.title LIKE ? OR q.content LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if ($category_filter > 0) {
    $query .= " AND c.id = ?";
    $params[] = $category_filter;
    $types .= "i";
}

if ($subject_filter > 0) {
    $query .= " AND s.id = ?";
    $params[] = $subject_filter;
    $types .= "i";
}

$query .= " ORDER BY q.created_at DESC LIMIT 20";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$questions = $stmt->get_result();
$stmt->close();
?>

<div class="container-fluid">
    <div class="row">
        <main class="col-md-12 px-md-4">
            <!-- Hero Section -->
            <div class="jumbotron bg-primary text-white rounded p-5 mb-4">
                <div class="container">
                    <h1 class="display-4">Selamat Datang di StudyTalk</h1>
                    <p class="lead">Sistem tanya jawab interaktif untuk mata pelajaran sekolah. Tanyakan, jawab, dan belajar bersama!</p>
                    <?php if (!is_logged_in()): ?>
                        <a class="btn btn-light btn-lg" href="register.php">Daftar Sekarang</a>
                        <a class="btn btn-outline-light btn-lg ms-2" href="login.php">Masuk</a>
                    <?php else: ?>
                        <a class="btn btn-light btn-lg" href="<?php echo is_admin() ? 'admin/index.php' : 'user/index.php'; ?>">
                            <?php echo is_admin() ? 'Panel Admin' : 'Dashboard'; ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Search and Filter Section -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="index.php" class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label">Cari Pertanyaan</label>
                            <input type="text" class="form-control" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Kata kunci...">
                        </div>
                        <div class="col-md-3">
                            <label for="category" class="form-label">Kategori</label>
                            <select class="form-control" id="category" name="category" onchange="updateSubjects()">
                                <option value="">Semua Kategori</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" <?php echo ($category_filter == $category['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="subject" class="form-label">Mata Pelajaran</label>
                            <select class="form-control" id="subject" name="subject">
                                <option value="">Semua Mata Pelajaran</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?php echo $subject['id']; ?>" <?php echo ($subject_filter == $subject['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($subject['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">Cari</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Questions List -->
            <div class="row">
                <div class="col-md-8">
                    <h3 class="mb-3">Pertanyaan Terbaru</h3>
                    <?php if ($questions->num_rows > 0): ?>
                        <?php while ($question = $questions->fetch_assoc()): ?>
                            <div class="card mb-3 question-card fade-in-up">
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <a href="question.php?id=<?php echo $question['id']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($question['title']); ?>
                                        </a>
                                    </h5>
                                    <div class="question-meta">
                                        <i class="fas fa-user"></i>
                                        <span><?php echo htmlspecialchars($question['username']); ?></span>
                                        <i class="fas fa-clock ms-2"></i>
                                        <span><?php echo date('d M Y H:i', strtotime($question['created_at'])); ?></span>
                                    </div>
                                    <p class="card-text"><?php echo htmlspecialchars(substr($question['content'], 0, 200)) . (strlen($question['content']) > 200 ? '...' : ''); ?></p>
                                    <div class="text-end">
                                        <span class="badge bg-primary"><?php echo htmlspecialchars($question['category_name'] . ' - ' . $question['subject_name']); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <h5>Tidak ada pertanyaan ditemukan</h5>
                            <p>Jadilah yang pertama bertanya! <?php if (!is_logged_in()): ?><a href="register.php">Daftar</a> atau <a href="login.php">masuk</a> untuk mulai bertanya.<?php endif; ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Sidebar -->
                <div class="col-md-4">
                    <!-- Categories -->
                    <div class="card mb-3">
                        <div class="card-header">
                            <h5 class="mb-0">Kategori</h5>
                        </div>
                        <div class="list-group list-group-flush">
                            <a href="index.php" class="list-group-item list-group-item-action">Semua Kategori</a>
                            <?php foreach ($categories as $category): ?>
                                <a href="index.php?category=<?php echo $category['id']; ?>" class="list-group-item list-group-item-action">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Quick Stats -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Statistik</h5>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-6">
                                    <h4 class="text-primary"><?php
                                        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM questions");
                                        $stmt->execute();
                                        $result = $stmt->get_result();
                                        echo $result->fetch_assoc()['count'];
                                        $stmt->close();
                                    ?></h4>
                                    <small class="text-muted">Pertanyaan</small>
                                </div>
                                <div class="col-6">
                                    <h4 class="text-success"><?php
                                        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM answers");
                                        $stmt->execute();
                                        $result = $stmt->get_result();
                                        echo $result->fetch_assoc()['count'];
                                        $stmt->close();
                                    ?></h4>
                                    <small class="text-muted">Jawaban</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
function updateSubjects() {
    const categoryId = document.getElementById('category').value;
    const subjectSelect = document.getElementById('subject');
    
    if (categoryId) {
        // In a real application, you might want to load subjects via AJAX
        // For now, we'll just clear the subject selection
        subjectSelect.innerHTML = '<option value="">Semua Mata Pelajaran</option>';
    } else {
        subjectSelect.innerHTML = '<option value="">Semua Mata Pelajaran</option>';
    }
}
</script>

<?php include 'includes/footer.php'; ?>
