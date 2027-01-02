<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

$question_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

$query_q = "SELECT q.*, m.semester
            FROM questions q
            JOIN mata_kuliah m ON q.matkul_id = m.id
            WHERE q.id = '$question_id' AND q.user_id = '$user_id'";
$result_q = mysqli_query($conn, $query_q);
$question = mysqli_fetch_assoc($result_q);

if (!$question) {
    echo "Pertanyaan tidak ditemukan atau kamu tidak punya izin untuk mengedit. <a href='index.php'>Kembali</a>";
    exit;
}

$matkul_result = mysqli_query($conn, "SELECT id, kode_matkul, nama_matkul, semester FROM mata_kuliah ORDER BY semester ASC, nama_matkul ASC");
$matkul_by_semester = [];
while ($row_m = mysqli_fetch_assoc($matkul_result)) {
    $matkul_by_semester[$row_m['semester']][] = $row_m;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matkul_id = (int) $_POST['matkul_id'];
    $judul     = mysqli_real_escape_string($conn, trim($_POST['judul']));
    $isi       = mysqli_real_escape_string($conn, trim($_POST['isi_pertanyaan']));

    if (empty($matkul_id) || empty($judul) || empty($isi)) {
        $error = "Semua kolom wajib diisi!";
    } else {
        $update = "UPDATE questions
                   SET matkul_id = '$matkul_id', judul = '$judul', isi_pertanyaan = '$isi'
                   WHERE id = '$question_id' AND user_id = '$user_id'";
        if (mysqli_query($conn, $update)) {
            header("Location: detail.php?id=$question_id");
            exit;
        } else {
            $error = "Gagal memperbarui pertanyaan: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pertanyaan - DISCUSSIN</title>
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
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h4 class="fw-bold mb-1">Edit Pertanyaan</h4>
                        <p class="text-muted small mb-4">Perbarui detail pertanyaan kamu di bawah ini.</p>

                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Semester</label>
                                <select id="semesterSelect" class="form-select" required>
                                    <?php for ($i = 1; $i <= 8; $i++): ?>
                                        <option value="<?= $i ?>" <?= ($question['semester'] == $i) ? 'selected' : '' ?>>
                                            Semester <?= $i ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Mata Kuliah</label>
                                <select id="matkulSelect" name="matkul_id" class="form-select" required></select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Judul Pertanyaan</label>
                                <input type="text" name="judul" class="form-control" required value="<?= htmlspecialchars($question['judul']) ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Isi / Detail Pertanyaan</label>
                                <textarea name="isi_pertanyaan" class="form-control" rows="6" required><?= htmlspecialchars($question['isi_pertanyaan']) ?></textarea>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="detail.php?id=<?= $question_id ?>" class="btn btn-outline-secondary">Batal</a>
                                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const dataMatkul = <?= json_encode($matkul_by_semester) ?>;
        const selectedMatkulId = <?= (int) $question['matkul_id'] ?>;
        const semesterSelect = document.getElementById('semesterSelect');
        const matkulSelect = document.getElementById('matkulSelect');

        function loadMatkul(smt, preselectId = null) {
            matkulSelect.innerHTML = '';
            if (!smt || !dataMatkul[smt]) {
                matkulSelect.disabled = true;
                matkulSelect.innerHTML = '<option value="">-- Pilih Semester Terlebih Dahulu --</option>';
                return;
            }
            matkulSelect.disabled = false;
            dataMatkul[smt].forEach(function (m) {
                const option = document.createElement('option');
                option.value = m.id;
                option.textContent = m.kode_matkul + ' - ' + m.nama_matkul;
                if (preselectId && m.id == preselectId) {
                    option.selected = true;
                }
                matkulSelect.appendChild(option);
            });
        }

        loadMatkul(semesterSelect.value, selectedMatkulId);

        semesterSelect.addEventListener('change', function () {
            loadMatkul(this.value);
        });
    </script>
</body>
</html>