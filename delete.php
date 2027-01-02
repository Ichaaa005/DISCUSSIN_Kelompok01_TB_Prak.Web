<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question_id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $user_id = $_SESSION['user_id'];

    // Pastikan pertanyaan milik user yang login
    $cek = mysqli_query($conn, "SELECT id FROM questions WHERE id = '$question_id' AND user_id = '$user_id'");
    if (mysqli_num_rows($cek) > 0) {
        // Hapus jawaban terkait dulu agar tidak bentrok foreign key
        mysqli_query($conn, "DELETE FROM answers WHERE question_id = '$question_id'");
        mysqli_query($conn, "DELETE FROM questions WHERE id = '$question_id' AND user_id = '$user_id'");
    }
}

header("Location: index.php");
exit;