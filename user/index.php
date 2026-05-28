<?php
require_once '../config.php';

if (!is_logged_in() || is_admin()) {
    redirect('../login.php');
}

$page_title = "Dashboard User - StudyTalk";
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
                        <a class="nav-link" href="ask.php">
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
                <h1 class="h2">Dashboard</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a class="btn btn-outline-primary" href="../index.php">
                            <i class="fas fa-reply"></i> Lihat Semua Pertanyaan 
                        </a>
                    <a href="../logout.php" class="btn btn-outline-secondary">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="card text-white bg-primary mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Pertanyaan Saya</h5>
                            <h2><?php
                                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM questions WHERE user_id = ?");
                                $stmt->bind_param("i", $_SESSION['user_id']);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                echo $result->fetch_assoc()['count'];
                                $stmt->close();
                            ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-success mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Jawaban Saya</h5>
                            <h2><?php
                                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM answers WHERE user_id = ?");
                                $stmt->bind_param("i", $_SESSION['user_id']);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                echo $result->fetch_assoc()['count'];
                                $stmt->close();
                            ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-info mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Upvotes Diterima</h5>
                            <h2><?php
                                $stmt = $conn->prepare("
                                    SELECT COUNT(*) as count 
                                    FROM votes v 
                                    JOIN answers a ON v.answer_id = a.id 
                                    WHERE a.user_id = ? AND v.vote_type = 'up'
                                ");
                                $stmt->bind_param("i", $_SESSION['user_id']);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                echo $result->fetch_assoc()['count'];
                                $stmt->close();
                            ?></h2>
                        </div>
                    </div>
                </div>
            </div>

            <h3>Pertanyaan Terbaru Saya</h3>
            <div class="table-responsive">
                <table class="table table-striped table-sm">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Mata Pelajaran</th>
                            <th>Jawaban</th>
                            <th>Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $conn->prepare("
                            SELECT q.id, q.title, s.name as subject_name, q.created_at,
                                   (SELECT COUNT(*) FROM answers WHERE question_id = q.id) as answer_count
                            FROM questions q
                            JOIN subjects s ON q.subject_id = s.id
                            WHERE q.user_id = ?
                            ORDER BY q.created_at DESC LIMIT 10
                        ");
                        $stmt->bind_param("i", $_SESSION['user_id']);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['subject_name']) . "</td>";
                            echo "<td>" . $row['answer_count'] . "</td>";
                            echo "<td>" . date('d M Y H:i', strtotime($row['created_at'])) . "</td>";
                            echo "<td><a href='../question.php?id=" . $row['id'] . "' class='btn btn-sm btn-primary'>Lihat</a></td>";
                            echo "</tr>";
                        }
                        $stmt->close();
                        ?>
                    </tbody>
                </table>
            </div>

            <h3>Jawaban Terbaru Saya</h3>
            <div class="table-responsive">
                <table class="table table-striped table-sm">
                    <thead>
                        <tr>
                            <th>Pertanyaan</th>
                            <th>Upvotes</th>
                            <th>Dijawab</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $conn->prepare("
                            SELECT a.id, q.title, a.created_at,
                                   (SELECT COUNT(*) FROM votes WHERE answer_id = a.id AND vote_type = 'up') as upvotes
                            FROM answers a
                            JOIN questions q ON a.question_id = q.id
                            WHERE a.user_id = ?
                            ORDER BY a.created_at DESC LIMIT 10
                        ");
                        $stmt->bind_param("i", $_SESSION['user_id']);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars(substr($row['title'], 0, 50)) . (strlen($row['title']) > 50 ? '...' : '') . "</td>";
                            echo "<td>" . $row['upvotes'] . "</td>";
                            echo "<td>" . date('d M Y H:i', strtotime($row['created_at'])) . "</td>";
                            echo "<td><a href='../question.php?id=" . $row['id'] . "' class='btn btn-sm btn-primary'>Lihat</a></td>";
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
