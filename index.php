<?php
session_start();
require_once 'config/koneksi.php';

$opsi_angkatan = [2027, 2026, 2025, 2024, 2023, 2022, 2021];
$opsi_prodi    = ['Teknik Informatika', 'Teknik Industri', 'Teknik Sipil', 'Arsitektur', 'Sistem Informasi'];
$opsi_kelas    = ['A', 'B', 'C', 'D', 'E'];

$keyword  = isset($_GET['q']) ? trim($_GET['q']) : '';
$semester = isset($_GET['semester']) ? (int) $_GET['semester'] : 0;
$angkatan = isset($_GET['angkatan']) ? trim($_GET['angkatan']) : '';
$prodi    = isset($_GET['prodi']) ? trim($_GET['prodi']) : '';
$kelas    = isset($_GET['kelas']) ? trim($_GET['kelas']) : '';
$status   = isset($_GET['status']) ? trim($_GET['status']) : '';

$where = [];

if ($keyword !== '') {
    $kw = mysqli_real_escape_string($conn, $keyword);
    $where[] = "(q.judul LIKE '%$kw%' OR q.isi_pertanyaan LIKE '%$kw%' OR m.nama_matkul LIKE '%$kw%')";
}
if ($semester >= 1 && $semester <= 8) {
    $where[] = "m.semester = $semester";
}
if ($angkatan !== '' && in_array((int)$angkatan, $opsi_angkatan)) {
    $ang = mysqli_real_escape_string($conn, $angkatan);
    $where[] = "u.angkatan = '$ang'";
}
if ($prodi !== '' && in_array($prodi, $opsi_prodi)) {
    $prd = mysqli_real_escape_string($conn, $prodi);
    $where[] = "u.prodi = '$prd'";
}
if ($kelas !== '' && in_array($kelas, $opsi_kelas)) {
    $kls = mysqli_real_escape_string($conn, $kelas);
    $where[] = "u.kelas = '$kls'";
}
if ($status === 'open' || $status === 'solved') {
    $where[] = "q.status = '$status'";
}

$where_sql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
$is_filtered = ($keyword !== '' || $semester > 0 || $angkatan !== '' || $prodi !== '' || $kelas !== '' || $status !== '');

// Ambil data pertanyaan + biodata penanya dari tabel users
$query = "SELECT q.*, u.nama_lengkap, u.angkatan, u.prodi, u.kelas, u.foto_profil,
          m.kode_matkul, m.nama_matkul, m.semester,
          (SELECT COUNT(*) FROM answers a WHERE a.question_id = q.id) AS total_jawaban
          FROM questions q
          JOIN users u ON q.user_id = u.id
          JOIN mata_kuliah m ON q.matkul_id = m.id
          $where_sql
          ORDER BY q.created_at DESC";
$result = mysqli_query($conn, $query);
$total_data = mysqli_num_rows($result);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DISCUSSIN - Forum Diskusi Mata Kuliah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">DISCUSSIN</a>
            <div class="d-flex align-items-center gap-2">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="profile.php" class="text-white text-decoration-none small me-2">
                        Halo, <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong>
                    </a>
                    <a href="profile.php" class="btn btn-light btn-sm text-primary fw-semibold">Profil</a>
                    <a href="auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
                <?php else: ?>
                    <a href="auth/login.php" class="btn btn-outline-light btn-sm">Login</a>
                    <a href="auth/register.php" class="btn btn-light btn-sm text-primary fw-semibold">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0">Daftar Pertanyaan Terbaru</h4>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="create.php" class="btn btn-primary btn-sm">+ Buat Pertanyaan</a>
            <?php endif; ?>
        </div>

        <!-- Form Filter & Pencarian -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form method="GET" action="index.php" class="row g-2 align-items-center">
                    <div class="col-12">
                        <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari judul, isi, atau mata kuliah..." value="<?= htmlspecialchars($keyword) ?>">
                    </div>
                    <div class="col-md-2 col-6">
                        <select name="semester" class="form-select form-select-sm">
                            <option value="0">Semua Semester</option>
                            <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?= $i ?>" <?= ($semester === $i) ? 'selected' : '' ?>>Semester <?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-2 col-6">
                        <select name="angkatan" class="form-select form-select-sm">
                            <option value="">Semua Angkatan</option>
                            <?php foreach ($opsi_angkatan as $thn): ?>
                                <option value="<?= $thn ?>" <?= ($angkatan == $thn) ? 'selected' : '' ?>><?= $thn ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 col-6">
                        <select name="prodi" class="form-select form-select-sm">
                            <option value="">Semua Program Studi</option>
                            <?php foreach ($opsi_prodi as $p): ?>
                                <option value="<?= htmlspecialchars($p) ?>" <?= ($prodi === $p) ? 'selected' : '' ?>><?= htmlspecialchars($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 col-6">
                        <select name="kelas" class="form-select form-select-sm">
                            <option value="">Semua Kelas</option>
                            <?php foreach ($opsi_kelas as $k): ?>
                                <option value="<?= $k ?>" <?= ($kelas === $k) ? 'selected' : '' ?>>Kelas <?= $k ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 col-12">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">Semua Status</option>
                            <option value="open" <?= ($status === 'open') ? 'selected' : '' ?>>Open</option>
                            <option value="solved" <?= ($status === 'solved') ? 'selected' : '' ?>>Solved</option>
                        </select>
                    </div>
                    <div class="col-12 d-flex gap-2 mt-2">
                        <button type="submit" class="btn btn-primary btn-sm px-4">Filter</button>
                        <?php if ($is_filtered): ?>
                            <a href="index.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Daftar Pertanyaan -->
        <?php if ($total_data > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <?php
                $avatar = !empty($row['foto_profil']) && file_exists('uploads/' . $row['foto_profil'])
                    ? 'uploads/' . htmlspecialchars($row['foto_profil'])
                    : 'https://ui-avatars.com/api/?name=' . urlencode($row['nama_lengkap']) . '&background=005792&color=fff&size=64';
                ?>
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-body">
                        <div>
                            <span class="badge bg-info text-dark mb-2">
                                Smt <?= $row['semester'] ?> | <?= htmlspecialchars($row['kode_matkul']) ?> - <?= htmlspecialchars($row['nama_matkul']) ?>
                            </span>
                            <?php if ($row['status'] === 'solved'): ?>
                                <span class="badge bg-success mb-2">Solved</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark mb-2">Open</span>
                            <?php endif; ?>
                            <?php if (!empty($row['angkatan'])): ?>
                                <span class="badge bg-secondary mb-2">Angkatan <?= htmlspecialchars($row['angkatan']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($row['prodi'])): ?>
                                <span class="badge bg-light text-dark border mb-2"><?= htmlspecialchars($row['prodi']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($row['kelas'])): ?>
                                <span class="badge bg-light text-dark border mb-2">Kelas <?= htmlspecialchars($row['kelas']) ?></span>
                            <?php endif; ?>
                            <h5 class="card-title fw-bold mb-1">
                                <a href="detail.php?id=<?= $row['id'] ?>" class="text-decoration-none text-dark">
                                    <?= htmlspecialchars($row['judul']) ?>
                                </a>
                            </h5>
                            <p class="card-text text-muted small mb-2">
                                <?= htmlspecialchars(substr($row['isi_pertanyaan'], 0, 140)) ?>...
                            </p>
                        </div>
                        <div class="d-flex justify-content-between align-items-center text-muted small mt-2">
                            <span class="d-flex align-items-center gap-2">
                                <img src="<?= $avatar ?>" alt="Avatar" class="rounded-circle object-fit-cover" width="24" height="24">
                                <span>Ditanyakan oleh <strong><?= htmlspecialchars($row['nama_lengkap']) ?></strong></span>
                            </span>
                            <span><?= $row['total_jawaban'] ?> Jawaban</span>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="card shadow-sm border-0">
                <div class="card-body text-center text-muted py-5">
                    <p class="mb-2">Tidak ada pertanyaan yang cocok dengan filter kamu.</p>
                    <a href="index.php" class="btn btn-outline-primary btn-sm">Tampilkan Semua Pertanyaan</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>