<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

// Ambil semua mata kuliah lalu kelompokkan per semester
$matkul_result = mysqli_query($conn, "SELECT id, kode_matkul, nama_matkul, semester FROM mata_kuliah ORDER BY semester ASC, nama_matkul ASC");
$matkul_by_semester = [];
while ($row_m = mysqli_fetch_assoc($matkul_result)) {
    $matkul_by_semester[$row_m['semester']][] = $row_m;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id   = $_SESSION['user_id'];
    $matkul_id = (int) $_POST['matkul_id'];
    $judul     = mysqli_real_escape_string($conn, trim($_POST['judul']));
    $isi       = mysqli_real_escape_string($conn, trim($_POST['isi_pertanyaan']));

    if (empty($matkul_id) || empty($judul) || empty($isi)) {
        $error = "Semua kolom wajib diisi!";
    } else {
        $query = "INSERT INTO questions (user_id, matkul_id, judul, isi_pertanyaan, status)
                  VALUES ('$user_id', '$matkul_id', '$judul', '$isi', 'open')";
        if (mysqli_query($conn, $query)) {
            header("Location: index.php");
            exit;
        } else {
            $error = "Gagal menyimpan pertanyaan: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Pertanyaan - DISCUSSIN</title>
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
                        <h4 class="fw-bold mb-1">Buat Pertanyaan Baru</h4>
                        <p class="text-muted small mb-4">Tanyakan materi kuliah yang belum dipahami agar bisa didiskusikan bersama.</p>

                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Semester</label>
                                <select id="semesterSelect" class="form-select" required>
                                    <option value="">-- Pilih Semester --</option>
                                    <?php for ($i = 1; $i <= 8; $i++): ?>
                                        <option value="<?= $i ?>">Semester <?= $i ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Mata Kuliah</label>
                                <select id="matkulSelect" name="matkul_id" class="form-select" disabled required>
                                    <option value="">-- Pilih Semester Terlebih Dahulu --</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Judul Pertanyaan</label>
                                <input type="text" name="judul" class="form-control" required placeholder="Contoh: Bagaimana cara menggunakan SESSION di PHP?">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Isi / Detail Pertanyaan</label>
                                <textarea name="isi_pertanyaan" class="form-control" rows="6" required placeholder="Jelaskan pertanyaan atau error yang kamu temui..."></textarea>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="index.php" class="btn btn-outline-secondary">Batal</a>
                                <button type="submit" class="btn btn-primary">Kirim Pertanyaan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const dataMatkul = <?= json_encode($matkul_by_semester) ?>;
        const semesterSelect = document.getElementById('semesterSelect');
        const matkulSelect = document.getElementById('matkulSelect');

        semesterSelect.addEventListener('change', function () {
            const smt = this.value;
            matkulSelect.innerHTML = '';

            if (!smt || !dataMatkul[smt]) {
                matkulSelect.disabled = true;
                matkulSelect.innerHTML = '<option value="">-- Pilih Semester Terlebih Dahulu --</option>';
                return;
            }

            matkulSelect.disabled = false;
            matkulSelect.innerHTML = '<option value="">-- Pilih Mata Kuliah Semester ' + smt + ' --</option>';

            dataMatkul[smt].forEach(function (m) {
                const option = document.createElement('option');
                option.value = m.id;
                option.textContent = m.kode_matkul + ' - ' + m.nama_matkul;
                matkulSelect.appendChild(option);
            });
        });
    </script>
</body>
</html>