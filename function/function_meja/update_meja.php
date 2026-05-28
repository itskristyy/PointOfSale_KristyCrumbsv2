<?php
include '../auth.php';
checkRole(['admin', 'kasir']);
include '../connect.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $redirect = $_GET['from'] === 'kasir' ? '../../kasir.php' : '../../admin.php?tab=meja';

    // Ambil status sekarang
    $q = mysqli_query($koneksi, "SELECT status FROM tb_meja WHERE id_meja = $id");
    if (!$q || mysqli_num_rows($q) === 0) {
        echo "<script>alert('Meja tidak ditemukan!'); window.location='$redirect';</script>";
        exit;
    }

    $meja = mysqli_fetch_assoc($q);
    $status_baru = $meja['status'] === 'kosong' ? 'terisi' : 'kosong';

    $update = mysqli_query($koneksi, "UPDATE tb_meja SET status='$status_baru' WHERE id_meja = $id");

    if ($update) {
        $pesan = $status_baru === 'terisi' ? 'Meja ditandai Terisi!' : 'Meja ditandai Kosong!';
        echo "<script>alert('$pesan'); window.location='$redirect';</script>";
    } else {
        echo "<script>alert('Gagal mengubah status meja!'); window.location='$redirect';</script>";
    }
} else {
    header("Location: ../../kasir.php");
}