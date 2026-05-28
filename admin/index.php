<?php
require_once '../config.php';

if (!is_logged_in() || !is_admin()) {
    redirect('../login.php');
}

$page_title = "Dasbor Admin - StudyTalk";
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
            <div class="position-sticky pt-3">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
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
                        <a class="nav-link" href="questions.php">
                            <i class="fas fa-question-circle"></i> Pertanyaan
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Dashboard Admin</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="../logout.php" class="btn btn-outline-secondary">
                        <i class="fas fa-sign-out-alt"></i> Keluar
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="col-md-3">
                    <div class="card text-white bg-primary mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Total Pengguna</h5>
                            <h2><?php
                                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users");
                                $stmt->execute();
                                $result = $stmt->get_result();
                                echo $result->fetch_assoc()['count'];
                                $stmt->close();
                            ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-success mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Total Pertanyaan</h5>
                            <h2><?php
                                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM questions");
                                $stmt->execute();
                                $result = $stmt->get_result();
                                echo $result->fetch_assoc()['count'];
                                $stmt->close();
                            ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-info mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Total Jawaban</h5>
                            <h2><?php
                                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM answers");
                                $stmt->execute();
                                $result = $stmt->get_result();
                                echo $result->fetch_assoc()['count'];
                                $stmt->close();
                            ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-warning mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Total Categories</h5>
                            <h2><?php
                                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM categories");
                                $stmt->execute();
                                $result = $stmt->get_result();
                                echo $result->fetch_assoc()['count'];
                                $stmt->close();
                            ?></h2>
                        </div>
                    </div>
                </div>
            </div>

            <h3>Pertanyaan Terbaru</h3>
            <div class="table-responsive">
                <table class="table table-striped table-sm">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Pengguna</th>
                            <th>Mata Pelajaran</th>
                            <th>Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $conn->prepare("
                            SELECT q.id, q.title, u.username, s.name as subject_name, q.created_at
                            FROM questions q
                            JOIN users u ON q.user_id = u.id
                            JOIN subjects s ON q.subject_id = s.id
                            ORDER BY q.created_at DESC LIMIT 10
                        ");
                        $stmt->execute();
                        $result = $stmt->get_result();
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['username']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['subject_name']) . "</td>";
                            echo "<td>" . date('Y-m-d H:i', strtotime($row['created_at'])) . "</td>";
                            echo "<td><a href='questions.php?action=view&id=" . $row['id'] . "' class='btn btn-sm btn-primary'>Lihat</a></td>";
                            echo "</tr>";
                        }
                        $stmt->close();
                        ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
