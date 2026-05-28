<?php
require_once '../config.php';

if (!is_logged_in() || !is_admin()) {
    redirect('../login.php');
}

$page_title = "Kelola Mata Pelajaran - Admin StudyTalk";
include '../includes/header.php';

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$message = '';
$message_type = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_subject'])) {
        $name = sanitize_input($_POST['name']);
        $category_id = (int)$_POST['category_id'];
        $description = sanitize_input($_POST['description']);

        if (empty($name)) {
            $message = "Nama mata pelajaran wajib diisi.";
            $message_type = "danger";
        } elseif (empty($category_id)) {
            $message = "Kategori wajib diisi.";
            $message_type = "danger";
        } else {
            $stmt = $conn->prepare("INSERT INTO subjects (name, category_id, description) VALUES (?, ?, ?)");
            $stmt->bind_param("sis", $name, $category_id, $description);
            if ($stmt->execute()) {
                $message = "Mata pelajaran berhasil ditambahkan.";
                $message_type = "success";
            } else {
                $message = "Terjadi kesalahan saat menambah mata pelajaran.";
                $message_type = "danger";
            }
            $stmt->close();
        }
    } elseif (isset($_POST['edit_subject'])) {
        $name = sanitize_input($_POST['name']);
        $category_id = (int)$_POST['category_id'];
        $description = sanitize_input($_POST['description']);

        if (empty($name)) {
            $message = "Nama mata pelajaran wajib diisi.";
            $message_type = "danger";
        } elseif (empty($category_id)) {
            $message = "Kategori wajib diisi.";
            $message_type = "danger";
        } else {
            $stmt = $conn->prepare("UPDATE subjects SET name = ?, category_id = ?, description = ? WHERE id = ?");
            $stmt->bind_param("sisi", $name, $category_id, $description, $id);
            if ($stmt->execute()) {
                $message = "Mata pelajaran berhasil diperbarui.";
                $message_type = "success";
            } else {
                $message = "Terjadi kesalahan saat memperbarui mata pelajaran.";
                $message_type = "danger";
            }
            $stmt->close();
        }
    } elseif (isset($_POST['delete_subject'])) {
        $del_id = (int)$_POST['delete_subject'];
        $stmt = $conn->prepare("DELETE FROM subjects WHERE id = ?");
        $stmt->bind_param("i", $del_id);
        if ($stmt->execute()) {
            $message = "Mata pelajaran berhasil dihapus.";
            $message_type = "success";
        } else {
            $message = "Terjadi kesalahan saat menghapus mata pelajaran.";
            $message_type = "danger";
        }
        $stmt->close();
    }
}

// Get subject data for editing
$subject = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $conn->prepare("SELECT * FROM subjects WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $subject = $result->fetch_assoc();
    $stmt->close();
}

// Get categories for dropdown
$categories = [];
$stmt = $conn->prepare("SELECT id, name FROM categories ORDER BY name");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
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
                        <a class="nav-link" href="categories.php">
                            <i class="fas fa-tags"></i> Kategori
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="subjects.php">
                            <i class="fas fa-book"></i> Mata Pelajaran
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-users"></i> Pengguna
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
                <h1 class="h2">Kelola Mata Pelajaran</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <?php if ($action === 'list'): ?>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
                            <i class="fas fa-plus"></i> Tambah Mata Pelajaran
                        </button>
                    <?php else: ?>
                        <a href="subjects.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali ke Daftar
                        </a>
                    <?php endif; ?>
                    <a href="../logout.php" class="btn btn-outline-secondary ms-2">
                        <i class="fas fa-sign-out-alt"></i> Keluar
                    </a>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($action === 'list'): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>Kategori</th>
                                <th>Deskripsi</th>
                                <th>Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->prepare("
                                SELECT s.id, s.name, s.description, s.created_at, c.name as category_name
                                FROM subjects s
                                JOIN categories c ON s.category_id = c.id
                                ORDER BY s.name
                            ");
                            $stmt->execute();
                            $result = $stmt->get_result();
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . $row['id'] . "</td>";
                                echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['category_name']) . "</td>";
                                echo "<td>" . htmlspecialchars(substr($row['description'], 0, 50)) . (strlen($row['description']) > 50 ? '...' : '') . "</td>";
                                echo "<td>" . date('Y-m-d', strtotime($row['created_at'])) . "</td>";
                                echo "<td>";
                                echo "<a href='subjects.php?action=edit&id=" . $row['id'] . "' class='btn btn-sm btn-primary me-1'><i class='fas fa-edit'></i> Ubah</a>";
                                echo "<button class='btn btn-sm btn-danger' data-bs-toggle='modal' data-bs-target='#deleteModal' data-id='" . $row['id'] . "' data-name='" . htmlspecialchars($row['name']) . "'><i class='fas fa-trash'></i> Hapus</button>";
                                echo "</td>";
                                echo "</tr>";
                            }
                            $stmt->close();
                            ?>
                        </tbody>
                    </table>
                </div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Hapus Mata Pelajaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus mata pelajaran "<span id="deleteSubjectName"></span>"?</p>
                <p class="text-danger">Tindakan ini tidak dapat dibatalkan dan dapat memengaruhi pertanyaan terkait.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <form method="POST" action="" style="display: inline;">
                    <input type="hidden" name="delete_subject" value="1">
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var deleteModal = document.getElementById('deleteModal');
    deleteModal.addEventListener('show.bs.modal', function(event) {
        var button = event.relatedTarget;
        var subjectId = button.getAttribute('data-id');
        var subjectName = button.getAttribute('data-name');
        document.getElementById('deleteSubjectName').textContent = subjectName;
        document.querySelector('#deleteModal form input[name="delete_subject"]').value = subjectId;
    });
});
</script>

<?php include '../includes/footer.php'; ?>
            <?php elseif ($action === 'edit' && $subject): ?>
                <h3>Ubah Mata Pelajaran</h3>
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama Mata Pelajaran</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($subject['name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="category_id" class="form-label">Kategori</label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <option value="">Pilih Kategori</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" <?php echo ($category['id'] == $subject['category_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?php echo htmlspecialchars($subject['description']); ?></textarea>
                    </div>
                    <button type="submit" name="edit_subject" class="btn btn-primary">Simpan Perubahan</button>
                    <a href="subjects.php" class="btn btn-secondary">Batal</a>
                </form>
            <?php else: ?>
                <div class="alert alert-warning">Mata pelajaran tidak ditemukan.</div>
            <?php endif; ?>
        </main>
    </div>
</div>
<!-- Add Subject Modal -->
<div class="modal fade" id="addSubjectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Mata Pelajaran Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama Mata Pelajaran</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="category_id" class="form-label">Kategori</label>
                        <select class="form-select" id="category_id" name="category_id" required    >
                            <option value="">Pilih Kategori</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="description" name="description" rows="4"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="add_subject" class="btn btn-primary">Tambah Mata Pelajaran</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
