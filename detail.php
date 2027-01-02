<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

$question_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($question_id <= 0) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';

// Proses kirim jawaban baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_jawaban'])) {
    $user_id = $_SESSION['user_id'];
    $isi_jawaban = mysqli_real_escape_string($conn, trim($_POST['isi_jawaban']));

    if (empty($isi_jawaban)) {
        $error = "Jawaban tidak boleh kosong!";
    } else {
        $insert = "INSERT INTO answers (question_id, user_id, isi_jawaban)
                   VALUES ('$question_id', '$user_id', '$isi_jawaban')";
        if (mysqli_query($conn, $insert)) {
            $success = "Jawaban berhasil dikirim!";
        } else {
            $error = "Gagal mengirim jawaban: " . mysqli_error($conn);
        }
    }
}

// Proses ubah status menjadi Solved (hanya untuk pembuat pertanyaan)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tandai_solved'])) {
    $user_id = $_SESSION['user_id'];
    mysqli_query($conn, "UPDATE questions SET status = 'solved' WHERE id = '$question_id' AND user_id = '$user_id'");
    header("Location: detail.php?id=$question_id");
    exit;
}

// Ambil detail pertanyaan
$query_q = "SELECT q.*, u.nama_lengkap AS nama_penanya, m.kode_matkul, m.nama_matkul, m.semester
            FROM questions q
            JOIN users u ON q.user_id = u.id
            JOIN mata_kuliah m ON q.matkul_id = m.id
            WHERE q.id = '$question_id'";
$result_q = mysqli_query($conn, $query_q);
$question = mysqli_fetch_assoc($result_q);

if (!$question) {
    echo "Pertanyaan tidak ditemukan. <a href='index.php'>Kembali ke beranda</a>";
    exit;
}

// Ambil daftar jawaban
$query_a = "SELECT a.*, u.nama_lengkap AS nama_penjawab
            FROM answers a
            JOIN users u ON a.user_id = u.id
            WHERE a.question_id = '$question_id'
            ORDER BY a.created_at ASC";
$answers_result = mysqli_query($conn, $query_a);
$jumlah_jawaban = mysqli_num_rows($answers_result);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($question['judul']) ?> - DISCUSSIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">DISCUSSIN</a>
            <div class="d-flex align-items-center gap-2">
                <a href="profile.php" class="text-white text-decoration-none small me-2">Halo, <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong></a>
                <a href="profile.php" class="btn btn-light btn-sm text-primary fw-semibold">Profil</a>
                <a href="auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <a href="index.php" class="btn btn-outline-secondary btn-sm mb-3">&larr; Kembali ke Daftar Pertanyaan</a>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <span class="badge bg-info text-dark">
                            Semester <?= $question['semester'] ?> | <?= htmlspecialchars($question['kode_matkul']) ?> - <?= htmlspecialchars($question['nama_matkul']) ?>
                        </span>
                        <?php if ($question['status'] === 'solved'): ?>
                            <span class="badge bg-success ms-1">Solved</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark ms-1">Open</span>
                        <?php endif; ?>
                    </div>

                    <?php if ($_SESSION['user_id'] == $question['user_id']): ?>
                        <div class="d-flex gap-2">
                            <?php if ($question['status'] === 'open'): ?>
                                <form method="POST" action="">
                                    <button type="submit" name="tandai_solved" class="btn btn-success btn-sm" onclick="return confirm('Tandai pertanyaan ini sebagai Solved?')">
                                        &#10003; Tandai Solved
                                    </button>
                                </form>
                            <?php endif; ?>
                            <a href="edit.php?id=<?= $question['id'] ?>" class="btn btn-outline-primary btn-sm">Edit</a>
                            <form method="POST" action="delete.php" onsubmit="return confirm('Yakin ingin menghapus pertanyaan ini beserta semua jawabannya?')">
                                <input type="hidden" name="id" value="<?= $question['id'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>

                <h3 class="fw-bold mt-2"><?= htmlspecialchars($question['judul']) ?></h3>
                <p class="text-muted small mb-3">Ditanyakan oleh <strong><?= htmlspecialchars($question['nama_penanya']) ?></strong></p>
                <div class="border-top pt-3">
                    <?= nl2br(htmlspecialchars($question['isi_pertanyaan'])) ?>
                </div>
            </div>
        </div>

        <h5 class="fw-bold mb-3"><?= $jumlah_jawaban ?> Jawaban</h5>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>

        <?php if ($jumlah_jawaban > 0): ?>
            <?php while ($ans = mysqli_fetch_assoc($answers_result)): ?>
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-body">
                        <p class="mb-2"><?= nl2br(htmlspecialchars($ans['isi_jawaban'])) ?></p>
                        <small class="text-muted">Dijawab oleh <strong><?= htmlspecialchars($ans['nama_penjawab']) ?></strong></small>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="card border-0 bg-white shadow-sm mb-3">
                <div class="card-body text-muted text-center py-4">
                    Belum ada jawaban. Jadilah yang pertama membantu!
                </div>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0 mt-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Tulis Jawaban Kamu</h5>
                <form method="POST" action="">
                    <div class="mb-3">
                        <textarea name="isi_jawaban" class="form-control" rows="4" required placeholder="Tulis jawaban atau solusi yang bisa membantu..."></textarea>
                    </div>
                    <button type="submit" name="kirim_jawaban" class="btn btn-primary">Kirim Jawaban</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>