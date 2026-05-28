<?php
require_once '../config.php';

if (!is_logged_in() || !is_admin()) {
    redirect('../login.php');
}

$page_title = "Moderasi Pertanyaan - Admin StudyTalk";
include '../includes/header.php';

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$message = '';
$message_type = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_question'])) {
        $del_id = (int)$_POST['delete_question'];
        $stmt = $conn->prepare("DELETE FROM questions WHERE id = ?");
        $stmt->bind_param("i", $del_id);
        if ($stmt->execute()) {
            $message = "Pertanyaan berhasil dihapus.";
            $message_type = "success";
        } else {
            $message = "Terjadi kesalahan saat menghapus pertanyaan.";
            $message_type = "danger";
        }
        $stmt->close();
    } elseif (isset($_POST['delete_answer'])) {
        $answer_id = (int)$_POST['answer_id'];
        $stmt = $conn->prepare("DELETE FROM answers WHERE id = ?");
        $stmt->bind_param("i", $answer_id);
        if ($stmt->execute()) {
            $message = "Jawaban berhasil dihapus.";
            $message_type = "success";
        } else {
            $message = "Terjadi kesalahan saat menghapus jawaban.";
            $message_type = "danger";
        }
        $stmt->close();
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
                        <a class="nav-link" href="categories.php">
                            <i class="fas fa-tags"></i> Kategori
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="subjects.php">
                            <i class="fas fa-book"></i> Mata Pelajaran
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-users"></i> Pengguna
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
                <h1 class="h2">Moderasi Pertanyaan & Jawaban</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="../logout.php" class="btn btn-outline-secondary">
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
                <h3>Pertanyaan Terbaru</h3>
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Judul</th>
                                <th>Nama Pengguna</th>
                                <th>Mata Pelajaran</th>
                                <th>Jawaban</th>
                                <th>Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->prepare("
                                SELECT q.id, q.title, u.username, s.name as subject_name, q.created_at,
                                       (SELECT COUNT(*) FROM answers WHERE question_id = q.id) as answer_count
                                FROM questions q
                                JOIN users u ON q.user_id = u.id
                                JOIN subjects s ON q.subject_id = s.id
                                ORDER BY q.created_at DESC
                            ");
                            $stmt->execute();
                            $result = $stmt->get_result();
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . $row['id'] . "</td>";
                                echo "<td>" . htmlspecialchars(substr($row['title'], 0, 50)) . (strlen($row['title']) > 50 ? '...' : '') . "</td>";
                                echo "<td>" . htmlspecialchars($row['username']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['subject_name']) . "</td>";
                                echo "<td>" . $row['answer_count'] . "</td>";
                                echo "<td>" . date('d M Y H:i', strtotime($row['created_at'])) . "</td>";
                                echo "<td>";
                                echo "<a href='../question.php?id=" . $row['id'] . "' class='btn btn-sm btn-primary me-1' target='_blank'><i class='fas fa-eye'></i> Lihat</a>";
                                echo "<button class='btn btn-sm btn-danger' data-bs-toggle='modal' data-bs-target='#deleteQuestionModal' data-id='" . $row['id'] . "' data-title='" . htmlspecialchars($row['title']) . "'><i class='fas fa-trash'></i> Hapus</button>";
                                echo "</td>";
                                echo "</tr>";
                            }
                            $stmt->close();
                            ?>
                        </tbody>
                    </table>
                </div>

                <h3 class="mt-5">Jawaban Terbaru</h3>
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Pertanyaan</th>
                                <th>Jawaban</th>
                                <th>Pengguna</th>
                                <th>Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->prepare("
                                SELECT a.id, q.id as question_id, q.title as question_title, LEFT(a.content, 100) as answer_content, u.username, a.created_at
                                FROM answers a
                                JOIN questions q ON a.question_id = q.id
                                JOIN users u ON a.user_id = u.id
                                ORDER BY a.created_at DESC LIMIT 20
                            ");
                            $stmt->execute();
                            $result = $stmt->get_result();
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . $row['id'] . "</td>";
                                echo "<td>" . htmlspecialchars(substr($row['question_title'], 0, 30)) . (strlen($row['question_title']) > 30 ? '...' : '') . "</td>";
                                echo "<td>" . htmlspecialchars($row['answer_content']) . (strlen($row['answer_content']) > 100 ? '...' : '') . "</td>";
                                echo "<td>" . htmlspecialchars($row['username']) . "</td>";
                                echo "<td>" . date('d M Y H:i', strtotime($row['created_at'])) . "</td>";
                                echo "<td>";
                                echo "<a href='../question.php?id=" . $row['question_id'] . "' class='btn btn-sm btn-primary me-1' target='_blank'><i class='fas fa-eye'></i> Lihat</a>";
                                echo "<button class='btn btn-sm btn-danger' data-bs-toggle='modal' data-bs-target='#deleteAnswerModal' data-id='" . $row['id'] . "' data-content='" . htmlspecialchars(substr($row['answer_content'], 0, 50)) . "'><i class='fas fa-trash'></i> Hapus</button>";
                                echo "</td>";
                                echo "</tr>";
                            }
                            $stmt->close();
                            ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- Delete Question Modal -->
<div class="modal fade" id="deleteQuestionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Hapus Pertanyaan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus pertanyaan "<span id="deleteQuestionTitle"></span>"?</p>
                <p class="text-danger">Tindakan ini tidak dapat dibatalkan dan akan menghapus semua jawaban dan suara terkait.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <form method="POST" action="" style="display: inline;">
                    <input type="hidden" name="delete_question" value="1">
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Delete Answer Modal -->
<div class="modal fade" id="deleteAnswerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Hapus Jawaban</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus jawaban ini?</p>
                <p class="text-muted">Jawaban: "<span id="deleteAnswerContent"></span>"</p>
                <p class="text-danger">Tindakan ini tidak dapat dibatalkan dan akan menghapus semua suara terkait.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <form method="POST" action="" style="display: inline;">
                    <input type="hidden" name="delete_answer" value="1">
                    <input type="hidden" name="answer_id" id="deleteAnswerId" value="">
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle delete question modal
    const deleteQuestionModal = document.getElementById('deleteQuestionModal');
    if (deleteQuestionModal) {
        deleteQuestionModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const questionId = button.getAttribute('data-id');
            const questionTitle = button.getAttribute('data-title');

            const modalTitle = deleteQuestionModal.querySelector('#deleteQuestionTitle');
            const hiddenInput = deleteQuestionModal.querySelector('#deleteQuestionId');

            if (modalTitle) modalTitle.textContent = questionTitle;
            if (hiddenInput) hiddenInput.value = questionId;
        });
    }

    // Handle delete answer modal
    const deleteAnswerModal = document.getElementById('deleteAnswerModal');
    if (deleteAnswerModal) {
        deleteAnswerModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const answerId = button.getAttribute('data-id');
            const answerContent = button.getAttribute('data-content');

            const modalContent = deleteAnswerModal.querySelector('#deleteAnswerContent');
            const hiddenInput = deleteAnswerModal.querySelector('#deleteAnswerId');

            if (modalContent) modalContent.textContent = answerContent;
            if (hiddenInput) hiddenInput.value = answerId;
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>
