<?php
include '../auth.php';
checkRole(['admin']);
include '../connect.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Cek role user yang mau dihapus
    $q = mysqli_query($koneksi, "SELECT role, username FROM tb_user WHERE id_user = $id");
    if (!$q || mysqli_num_rows($q) === 0) {
        echo "<script>alert('User tidak ditemukan!'); window.location='../../admin.php?tab=user';</script>";
        exit;
    }

    $user = mysqli_fetch_assoc($q);

    // Proteksi: admin tidak bisa hapus user dengan role owner
    if ($user['role'] === 'owner') {
        echo "<script>alert('User Owner tidak dapat dihapus!'); window.location='../../admin.php?tab=user';</script>";
        exit;
    }

    // Proteksi: tidak bisa hapus diri sendiri
    if ($user['username'] === $_SESSION['username']) {
        echo "<script>alert('Kamu tidak bisa menghapus akunmu sendiri!'); window.location='../../admin.php?tab=user';</script>";
        exit;
    }

    $result = mysqli_query($koneksi, "DELETE FROM tb_user WHERE id_user = $id");

    if ($result) {
        echo "<script>alert('User berhasil dihapus!'); window.location='../../admin.php?tab=user';</script>";
    } else {
        echo "<script>alert('Gagal menghapus user!'); window.location='../../admin.php?tab=user';</script>";
    }
} else {
    header("Location: ../../admin.php?tab=user");
}