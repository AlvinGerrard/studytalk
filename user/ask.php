<?php
require_once '../config.php';

if (!is_logged_in() || is_admin()) {
    redirect('../login.php');
}

$page_title = "Tanyakan Pertanyaan - StudyTalk";
include '../includes/header.php';

$message = '';
$message_type = '';

// Get categories and subjects for dropdown
$categories = [];
$stmt = $conn->prepare("SELECT id, name FROM categories ORDER BY name");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize_input($_POST['title']);
    $content = sanitize_input($_POST['content']);
    $subject_id = (int)$_POST['subject_id'];

    // Validation
    if (empty($title)) {
        $message = "Judul pertanyaan wajib diisi.";
        $message_type = "danger";
    } elseif (empty($content)) {
        $message = "Isi pertanyaan wajib diisi.";
        $message_type = "danger";
    } elseif (empty($subject_id)) {
        $message = "Mata pelajaran wajib dipilih.";
        $message_type = "danger";
    } else {
        // Verify the selected subject actually exists
        $checkStmt = $conn->prepare("SELECT id FROM subjects WHERE id = ?");
        $checkStmt->bind_param("i", $subject_id);
        $checkStmt->execute();
        $checkRes = $checkStmt->get_result();
        if ($checkRes->num_rows === 0) {
            $message = "Mata pelajaran tidak valid.";
            $message_type = "danger";
            $checkStmt->close();
        } else {
            $checkStmt->close();
            // Insert question
            $stmt = $conn->prepare("INSERT INTO questions (title, content, user_id, subject_id) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssii", $title, $content, $_SESSION['user_id'], $subject_id);
            
            if ($stmt->execute()) {
                $question_id = $conn->insert_id;
                $message = "Pertanyaan berhasil dikirim!";
                $message_type = "success";
                // Redirect to the question page
                redirect("../question.php?id=$question_id");
            } else {
                $message = "Gagal mengirim pertanyaan. Silakan coba lagi.";
                $message_type = "danger";
            }
            $stmt->close();
        }
    }
}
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
                        <a class="nav-link active" href="ask.php">
                            <i class="fas fa-plus-circle"></i> Tanyakan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="questions.php">
                            <i class="fas fa-question-circle"></i> Pertanyaan
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Tanyakan Pertanyaan Baru</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="../logout.php" class="btn btn-outline-secondary">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Buat Pertanyaan Baru</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="title" class="form-label">Judul Pertanyaan <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="title" name="title" required maxlength="255" placeholder="Tuliskan judul pertanyaan yang jelas...">
                                    <div class="form-text">Judul harus spesifik dan mudah dipahami</div>
                                </div>

                                <div class="mb-3">
                                    <label for="category_id" class="form-label">Kategori <span class="text-danger">*</span></label>
                                    <select class="form-control" id="category_id" name="category_id" required onchange="updateSubjects()">
                                        <option value="">Pilih Kategori</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="subject_id" class="form-label">Mata Pelajaran <span class="text-danger">*</span></label>
                                    <select class="form-control" id="subject_id" name="subject_id" required>
                                        <option value="">Pilih Kategori terlebih dahulu</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="content" class="form-label">Isi Pertanyaan <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="content" name="content" rows="8" required placeholder="Jelaskan pertanyaan Anda secara detail. Sertakan konteks yang diperlukan, contoh, atau informasi tambahan yang membantu orang lain memahami dan menjawab pertanyaan Anda."></textarea>
                                    <div class="form-text">Berikan detail sebanyak mungkin agar pertanyaan mudah dijawab</div>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary btn-lg">Kirim Pertanyaan</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card mt-4">
                        <div class="card-header">
                            <h6 class="mb-0">Tips Membuat Pertanyaan yang Baik</h6>
                        </div>
                        <div class="card-body">
                            <ul class="mb-0">
                                <li>Gunakan judul yang spesifik dan jelas</li>
                                <li>Berikan konteks yang cukup tentang masalah Anda</li>
                                <li>Sertakan contoh jika memungkinkan</li>
                                <li>Periksa kembali sebelum mengirim</li>
                                <li>Gunakan bahasa yang sopan dan jelas</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
function updateSubjects() {
    const categoryId = document.getElementById('category_id').value;
    const subjectSelect = document.getElementById('subject_id');

    if (!categoryId) {
        subjectSelect.innerHTML = '<option value="">Pilih Kategori terlebih dahulu</option>';
        subjectSelect.disabled = true;
        return;
    }

    subjectSelect.disabled = true;
    subjectSelect.innerHTML = '<option value="">Memuat mata pelajaran...</option>';

    fetch('../get_subjects.php?category_id=' + encodeURIComponent(categoryId))
        .then(response => response.json())
        .then(data => {
            if (data.success && Array.isArray(data.subjects) && data.subjects.length > 0) {
                subjectSelect.innerHTML = '<option value="">Pilih Mata Pelajaran</option>';
                data.subjects.forEach(s => {
                    const opt = document.createElement('option');
                    opt.value = s.id;
                    opt.textContent = s.name;
                    subjectSelect.appendChild(opt);
                });
                subjectSelect.disabled = false;
            } else {
                subjectSelect.innerHTML = '<option value="">Belum ada mata pelajaran</option>';
                subjectSelect.disabled = true;
            }
        })
        .catch(err => {
            subjectSelect.innerHTML = '<option value="">Gagal memuat mata pelajaran</option>';
            subjectSelect.disabled = true;
            console.error('Failed to load subjects:', err);
        });
}

// Simple form validation
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        const title = document.getElementById('title').value.trim();
        const content = document.getElementById('content').value.trim();
        const subject = document.getElementById('subject_id').value;

        if (title.length < 10) {
            alert('Judul pertanyaan minimal 10 karakter');
            e.preventDefault();
            return;
        }

        if (content.length < 20) {
            alert('Isi pertanyaan minimal 20 karakter');
            e.preventDefault();
            return;
        }

        if (!subject) {
            alert('Silakan pilih mata pelajaran');
            e.preventDefault();
            return;
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>
