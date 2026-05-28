<!-- print_invoice.php -->

<?php
if (session_status() === PHP_SESSION_NONE) session_start();
include 'function/auth.php';
checkRole(['kasir', 'admin', 'owner']);
include 'function/connect.php';

$id = intval($_GET['id'] ?? 0);
$pesanan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM tb_pesanan WHERE id_pesanan = $id"));
if (!$pesanan) {
  echo "Pesanan tidak ditemukan.";
  exit;
}

if (empty($pesanan['nama_kasir']) && !empty($_SESSION['username'])) {
  $u = $_SESSION['username'];
  mysqli_query($koneksi, "UPDATE tb_pesanan SET nama_kasir = '" . mysqli_real_escape_string($koneksi, $u) . "' WHERE id_pesanan = $id");
  $pesanan['nama_kasir'] = $u;
}

$details = mysqli_query(
  $koneksi,
  "SELECT d.jumlah, d.subtotal, d.catatan, m.nama_menu, m.harga, m.kategori
   FROM tb_detail_pesanan d
   JOIN tb_menu m ON d.id_menu = m.id_menu
   WHERE d.id_pesanan = $id"
);
$rows = [];
while ($d = mysqli_fetch_assoc($details)) $rows[] = $d;

$total       = $pesanan['total_harga'];
$bayar       = $pesanan['uang_bayar'] ?? 0;
$kembalian   = max(0, $bayar - $total);
$jumlah_item = array_sum(array_column($rows, 'jumlah'));
$metode      = strtoupper($pesanan['metode_bayar'] ?? 'TUNAI');
$status      = $pesanan['status_bayar'] === 'lunas' ? 'LUNAS' : 'BELUM BAYAR';
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <title>Struk #<?= str_pad($id, 5, '0', STR_PAD_LEFT) ?> - KristyCrumbs</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Courier New', Courier, monospace;
      font-size: 12px;
      background: #eee;
      color: #000;
    }

    .no-print {
      padding: 10px 16px;
      background: #222;
      display: flex;
      gap: 8px;
      align-items: center;
    }

    .no-print span {
      color: #fff;
      font-family: sans-serif;
      font-size: 13px;
      font-weight: 600;
      flex: 1;
    }

    .no-print a,
    .no-print button {
      padding: 6px 14px;
      font-size: 12px;
      border-radius: 3px;
      cursor: pointer;
      border: none;
      font-family: sans-serif;
      font-weight: 600;
      text-decoration: none;
    }

    .no-print a {
      background: transparent;
      color: #fff;
      border: 1px solid #fff;
    }

    .no-print .cetak {
      background: #fff;
      color: #222;
    }

    .page {
      display: flex;
      justify-content: center;
      padding: 24px 0;
    }

    .struk {
      width: 340px;
      background: #fff;
      padding: 16px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
    }

    /* Header */
    .header {
      text-align: center;
      margin-bottom: 10px;
    }

    .header .nama-toko {
      font-size: 18px;
      font-weight: 900;
      letter-spacing: 2px;
      font-family: Georgia, serif;
    }

    .header .sub {
      font-size: 10px;
      letter-spacing: 2px;
    }

    .header .no-struk {
      font-size: 11px;
      margin-top: 4px;
      font-weight: 700;
    }

    /* Garis */
    .g-solid {
      border: none;
      border-top: 1px solid #000;
      margin: 8px 0;
    }

    .g-dash {
      border: none;
      border-top: 1px dashed #000;
      margin: 8px 0;
    }

    .g-equal {
      border: none;
      border-top: 2px solid #000;
      margin: 8px 0;
    }

    /* Info rows */
    .row {
      display: flex;
      justify-content: space-between;
      font-size: 11px;
      margin-bottom: 2px;
    }

    .row .lbl {
      color: #444;
    }

    .row .val {
      font-weight: 600;
      text-align: right;
    }

    /* Section */
    .section {
      font-size: 10px;
      letter-spacing: 1px;
      text-transform: uppercase;
      margin: 6px 0 4px;
    }

    /* Item */
    .item {
      margin-bottom: 6px;
    }

    .item-top {
      display: flex;
      justify-content: space-between;
      font-weight: 700;
      font-size: 12px;
      gap: 6px;
    }

    .item-top .nama {
      flex: 1;
    }

    .item-top .sub {
      flex-shrink: 0;
    }

    .item-detail {
      font-size: 10px;
      color: #555;
      padding-left: 12px;
    }

    .item-note {
      font-size: 10px;
      font-style: italic;
      padding: 1px 6px;
      margin: 2px 0 0 12px;
      border-left: 2px solid #000;
    }

    /* Total */
    .total-besar {
      display: flex;
      justify-content: space-between;
      font-size: 15px;
      font-weight: 900;
      padding: 6px 0;
      border-top: 2px solid #000;
      border-bottom: 2px solid #000;
      margin: 6px 0;
    }

    .kembalian {
      display: flex;
      justify-content: space-between;
      font-size: 13px;
      font-weight: 800;
      margin-top: 4px;
    }

    /* Footer */
    .footer {
      text-align: center;
      margin-top: 10px;
    }

    .footer .thx {
      font-size: 13px;
      font-weight: 700;
      font-family: Georgia, serif;
    }

    .footer .sub {
      font-size: 10px;
      color: #555;
      margin-bottom: 6px;
    }

    .footer .bar {
      font-size: 18px;
      letter-spacing: 4px;
      margin: 4px 0 2px;
    }

    .footer .code {
      font-size: 9px;
      color: #888;
      letter-spacing: 1px;
    }

    @media print {
      .no-print {
        display: none !important;
      }

      body {
        background: #fff;
      }

      .page {
        padding: 0;
      }

      .struk {
        box-shadow: none;
        width: 100%;
        max-width: 340px;
        margin: 0 auto;
      }
    }
  </style>
</head>

<body>

  <div class="no-print">
    <span>🖨️ Struk #<?= str_pad($id, 5, '0', STR_PAD_LEFT) ?></span>
    <a href="kasir.php">← Kembali</a>
    <button class="cetak" onclick="window.print()">🖨 Print Struk</button>
  </div>

  <div class="page">
    <div class="struk">

      <!-- Header -->
      <div class="header">
        <div class="nama-toko">KristyCrumbs</div>
        <div class="sub">POINT OF SALE SYSTEM</div>
        <div class="no-struk">STRUK #<?= str_pad($id, 5, '0', STR_PAD_LEFT) ?></div>
      </div>

      <hr class="g-equal">

      <!-- Info Transaksi -->
      <div class="row"><span class="lbl">Tanggal</span><span class="val"><?= date('d M Y', strtotime($pesanan['tgl_pesanan'])) ?></span></div>
      <div class="row"><span class="lbl">Jam</span><span class="val"><?= date('H:i:s', strtotime($pesanan['tgl_pesanan'])) ?></span></div>
      <div class="row"><span class="lbl">Pelanggan</span><span class="val"><?= htmlspecialchars($pesanan['nama_pelanggan']) ?></span></div>
      <div class="row"><span class="lbl">No. Meja</span><span class="val">Meja <?= intval($pesanan['no_meja']) ?></span></div>
      <div class="row"><span class="lbl">Kasir</span><span class="val"><?= htmlspecialchars($pesanan['nama_kasir'] ?? '-') ?></span></div>
      <div class="row"><span class="lbl">Metode Bayar</span><span class="val"><?= $metode ?></span></div>
      <div class="row"><span class="lbl">Status</span><span class="val"><?= $status ?></span></div>

      <hr class="g-dash">

      <!-- Detail Pesanan -->
      <div class="section">-- Detail Pesanan (<?= $jumlah_item ?> item) --</div>

      <?php foreach ($rows as $i => $d): ?>
        <div class="item">
          <div class="item-top">
            <span class="nama"><?= ($i + 1) ?>. <?= htmlspecialchars($d['nama_menu']) ?></span>
            <span class="sub">Rp <?= number_format($d['subtotal'], 0, ',', '.') ?></span>
          </div>
          <div class="item-detail">
            <?= $d['jumlah'] ?> pcs x Rp <?= number_format($d['harga'], 0, ',', '.') ?>
            | <?= ucfirst($d['kategori']) ?>
          </div>
          <?php if (!empty($d['catatan'])): ?>
            <div class="item-note">Catatan: <?= htmlspecialchars($d['catatan']) ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

      <hr class="g-dash">

      <!-- Total -->
      <div class="row"><span>Subtotal</span><span>Rp <?= number_format($total, 0, ',', '.') ?></span></div>
      <div class="total-besar">
        <span>TOTAL</span>
        <span>Rp <?= number_format($total, 0, ',', '.') ?></span>
      </div>
      <div class="row"><span>Uang Bayar</span><span>Rp <?= number_format($bayar, 0, ',', '.') ?></span></div>
      <div class="kembalian">
        <span>Kembalian</span>
        <span>Rp <?= number_format($kembalian, 0, ',', '.') ?></span>
      </div>

      <hr class="g-equal">

      <!-- Footer -->
      <div class="footer">
        <div class="thx">Terima Kasih!</div>
        <div class="sub">Selamat menikmati pesanan Anda</div>
        <hr class="g-dash">
        <div class="bar">||| || |||| ||| || ||||</div>
        <div class="code">TRX-<?= str_pad($id, 8, '0', STR_PAD_LEFT) ?> | <?= date('dmY') ?></div>
      </div>

    </div>
  </div>

  <script>
    window.onload = function() {
      setTimeout(() => window.print(), 600);
    };
  </script>
</body>

</html>