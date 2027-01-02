<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$opsi_angkatan = [2027, 2026, 2025, 2024, 2023, 2022, 2021];
$opsi_prodi    = ['Teknik Informatika', 'Teknik Industri', 'Teknik Sipil', 'Arsitektur', 'Sistem Informasi'];
$opsi_kelas    = ['A', 'B', 'C', 'D', 'E'];

$error = '';
$success = '';

$res_user = mysqli_query($conn, "SELECT * FROM users WHERE id = '$user_id'");
$user = mysqli_fetch_assoc($res_user);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = mysqli_real_escape_string($conn, trim($_POST['nama_lengkap']));
    $angkatan = mysqli_real_escape_string($conn, trim($_POST['angkatan']));
    $prodi    = mysqli_real_escape_string($conn, trim($_POST['prodi']));
    $kelas    = mysqli_real_escape_string($conn, trim($_POST['kelas']));
    $bio      = mysqli_real_escape_string($conn, trim($_POST['bio']));

    $foto_sql = "";

    if (!empty($_FILES['foto_profil']['name'])) {
        $file_name = $_FILES['foto_profil']['name'];
        $file_tmp  = $_FILES['foto_profil']['tmp_name'];
        $file_size = $_FILES['foto_profil']['size'];
        $ext       = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed   = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ext, $allowed)) {
            $error = "Format foto harus JPG, JPEG, PNG, atau WEBP!";
        } elseif ($file_size > 2 * 1024 * 1024) {
            $error = "Ukuran foto maksimal 2MB!";
        } else {
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            $new_name = 'profil_' . $user_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($file_tmp, 'uploads/' . $new_name)) {
                if (!empty($user['foto_profil']) && file_exists('uploads/' . $user['foto_profil'])) {
                    unlink('uploads/' . $user['foto_profil']);
                }
                $foto_sql = ", foto_profil = '$new_name'";
            } else {
                $error = "Gagal mengupload foto.";
            }
        }
    }

    if ($error === '') {
        $update = "UPDATE users
                   SET nama_lengkap = '$nama',
                       angkatan = '$angkatan',
                       prodi = '$prodi',
                       kelas = '$kelas',
                       bio = '$bio'
                       $foto_sql
                   WHERE id = '$user_id'";
        if (mysqli_query($conn, $update)) {
            $_SESSION['nama'] = $nama;
            $success = "Profil berhasil diperbarui!";
            $res_user = mysqli_query($conn, "SELECT * FROM users WHERE id = '$user_id'");
            $user = mysqli_fetch_assoc($res_user);
        } else {
            $error = "Gagal memperbarui profil: " . mysqli_error($conn);
        }
    }
}

$foto_url = !empty($user['foto_profil']) && file_exists('uploads/' . $user['foto_profil'])
    ? 'uploads/' . htmlspecialchars($user['foto_profil'])
    : 'https://ui-avatars.com/api/?name=' . urlencode($user['nama_lengkap']) . '&background=005792&color=fff&size=150';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - DISCUSSIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">DISCUSSIN</a>
            <div class="d-flex align-items-center gap-2">
                <a href="profile.php" class="text-white text-decoration-none small me-2">
                    Halo, <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong>
                </a>
                <a href="profile.php" class="btn btn-light btn-sm text-primary fw-semibold">Profil</a>
                <a href="auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <div class="row justify-content-center">
            <div class="col-md-7">
                <a href="index.php" class="btn btn-outline-secondary btn-sm mb-3">&larr; Kembali ke Beranda</a>

                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <img src="<?= $foto_url ?>" alt="Foto Profil" class="rounded-circle object-fit-cover border shadow-sm" width="120" height="120">
                            <h4 class="fw-bold mt-3 mb-0"><?= htmlspecialchars($user['nama_lengkap']) ?></h4>
                            <p class="text-muted small mb-0">
                                <?= !empty($user['prodi']) ? htmlspecialchars($user['prodi']) : 'Prodi belum diisi' ?>
                                <?= !empty($user['angkatan']) ? ' • Angkatan ' . htmlspecialchars($user['angkatan']) : '' ?>
                                <?= !empty($user['kelas']) ? ' • Kelas ' . htmlspecialchars($user['kelas']) : '' ?>
                            </p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?= $success ?></div>
                        <?php endif; ?>

                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Foto Profil</label>
                                <input type="file" name="foto_profil" class="form-control form-control-sm" accept="image/*">
                                <div class="form-text">Format: JPG, PNG, WEBP. Maksimal 2MB.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Nama Lengkap</label>
                                <input type="text" name="nama_lengkap" class="form-control" required value="<?= htmlspecialchars($user['nama_lengkap']) ?>">
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Angkatan</label>
                                    <select name="angkatan" class="form-select">
                                        <option value="">-- Pilih --</option>
                                        <?php foreach ($opsi_angkatan as $thn): ?>
                                            <option value="<?= $thn ?>" <?= ($user['angkatan'] == $thn) ? 'selected' : '' ?>><?= $thn ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-5">
                                    <label class="form-label fw-semibold">Program Studi</label>
                                    <select name="prodi" class="form-select">
                                        <option value="">-- Pilih --</option>
                                        <?php foreach ($opsi_prodi as $p): ?>
                                            <option value="<?= htmlspecialchars($p) ?>" <?= ($user['prodi'] === $p) ? 'selected' : '' ?>><?= htmlspecialchars($p) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-semibold">Kelas</label>
                                    <select name="kelas" class="form-select">
                                        <option value="">-- Pilih --</option>
                                        <?php foreach ($opsi_kelas as $k): ?>
                                            <option value="<?= $k ?>" <?= ($user['kelas'] === $k) ? 'selected' : '' ?>>Kelas <?= $k ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Bio Singkat</label>
                                <textarea name="bio" class="form-control" rows="3" placeholder="Ceritakan sedikit tentang dirimu..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">Simpan Profil</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>