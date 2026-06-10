<?php
// FILE: index.php
session_start();
require_once 'includes/koneksi.php';
requireLogin();
$page_title="Dashboard"; $page_desc="Ringkasan data inventori CV. Global Star Teknindo";

$total_barang  = $koneksi->query("SELECT COUNT(*) c FROM barang")->fetch_assoc()['c'];
$total_masuk   = $koneksi->query("SELECT COALESCE(SUM(jumlah),0) c FROM barang_masuk WHERE MONTH(tanggal_masuk)=MONTH(NOW()) AND YEAR(tanggal_masuk)=YEAR(NOW())")->fetch_assoc()['c'];
$total_keluar  = $koneksi->query("SELECT COALESCE(SUM(jumlah),0) c FROM barang_keluar WHERE MONTH(tanggal_keluar)=MONTH(NOW()) AND YEAR(tanggal_keluar)=YEAR(NOW())")->fetch_assoc()['c'];
$stok_warning  = $koneksi->query("SELECT COUNT(*) c FROM barang WHERE stok<=stok_minimum")->fetch_assoc()['c'];
$pjn_menunggu  = $koneksi->query("SELECT COUNT(*) c FROM pengajuan_barang WHERE status='menunggu'")->fetch_assoc()['c'];
$pjn_disetujui = isStaf() ? $koneksi->query("SELECT COUNT(*) c FROM pengajuan_barang WHERE status='disetujui' AND id_staf={$_SESSION['id_user']}")->fetch_assoc()['c'] : 0;

$q_kritis = $koneksi->query("SELECT b.*,k.nama_kategori FROM barang b JOIN kategori k ON b.id_kategori=k.id_kategori WHERE b.stok<=b.stok_minimum*2 ORDER BY b.stok ASC LIMIT 6");
$q_trans  = $koneksi->query("SELECT 'Masuk' j,bm.no_penerimaan no,br.nama_barang,bm.jumlah,bm.tanggal_masuk tgl,br.satuan FROM barang_masuk bm JOIN barang br ON bm.id_barang=br.id_barang UNION ALL SELECT 'Keluar',bk.no_pengeluaran,br.nama_barang,bk.jumlah,bk.tanggal_keluar,br.satuan FROM barang_keluar bk JOIN barang br ON bk.id_barang=br.id_barang ORDER BY tgl DESC LIMIT 8");

include 'includes/header.php';
?>
<?php if(isset($_GET['err'])&&$_GET['err']==='akses'): ?>
<div class="alert alert-danger">⚠️ Akses ditolak. Halaman tersebut tidak tersedia untuk role Anda.</div>
<?php endif; ?>

<div class="stat-grid">
  <div class="stat-card"><div class="stat-icon blue">📦</div><div><div class="stat-val"><?=$total_barang?></div><div class="stat-lbl">Jenis Barang</div></div></div>
  <div class="stat-card"><div class="stat-icon green">📥</div><div><div class="stat-val"><?=$total_masuk?></div><div class="stat-lbl">Masuk Bulan Ini</div></div></div>
  <div class="stat-card"><div class="stat-icon yellow">📤</div><div><div class="stat-val"><?=$total_keluar?></div><div class="stat-lbl">Keluar Bulan Ini</div></div></div>
  <div class="stat-card"><div class="stat-icon red">🚨</div><div><div class="stat-val"><?=$stok_warning?></div><div class="stat-lbl">Stok Perlu Perhatian</div></div></div>
</div>

<?php if($pjn_menunggu > 0 && isAdminOrKepala()): ?>
<div class="alert alert-warning">
  ⏳ Terdapat <strong><?=$pjn_menunggu?></strong> pengajuan barang yang menunggu persetujuan.
  <a href="approval.php" style="font-weight:700;margin-left:10px;color:inherit;">Proses Sekarang →</a>
</div>
<?php endif; ?>
<?php if($pjn_disetujui > 0 && isStaf()): ?>
<div class="alert alert-success">
  ✅ Terdapat <strong><?=$pjn_disetujui?></strong> pengajuan yang sudah disetujui Kepala Gudang dan menunggu eksekusi penerimaan barang.
  <a href="barang_masuk.php" style="font-weight:700;margin-left:10px;color:inherit;">Input Barang Masuk →</a>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;">
  <div class="card">
    <div class="card-head"><h3>⚠️ Peringatan Stok</h3><span>Stok menipis & kritis</span></div>
    <div class="card-body" style="padding:8px 16px;">
      <?php if($q_kritis->num_rows===0): ?>
        <p style="color:var(--muted);text-align:center;padding:20px 0;font-size:13px;">✅ Semua stok aman</p>
      <?php else: while($r=$q_kritis->fetch_assoc()): $s=getStatusStok($r['stok'],$r['stok_minimum']); ?>
      <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border);">
        <div>
          <div style="font-size:13px;font-weight:600;"><?=sanitize($r['nama_barang'])?></div>
          <div style="font-size:11px;color:var(--muted);"><?=sanitize($r['nama_kategori'])?> &bull; <?=$r['ukuran']?></div>
        </div>
        <div style="text-align:right;">
          <div style="font-size:20px;font-weight:800;color:<?=$s['color']?>"><?=$r['stok']?></div>
          <span class="badge <?=$s['class']?>"><?=$s['label']?></span>
        </div>
      </div>
      <?php endwhile; endif; ?>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h3>🕐 Transaksi Terakhir</h3></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Jenis</th><th>Barang</th><th>Jml</th><th>Tanggal</th></tr></thead>
        <tbody>
          <?php while($r=$q_trans->fetch_assoc()): ?>
          <tr>
            <td><?=$r['j']==='Masuk'?'<span class="badge badge-in">▲ Masuk</span>':'<span class="badge badge-out">▼ Keluar</span>'?></td>
            <td style="max-width:150px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?=sanitize($r['nama_barang'])?></td>
            <td><strong><?=$r['jumlah']?></strong></td>
            <td style="font-size:12px;color:var(--muted);"><?=date('d/m/Y',strtotime($r['tgl']))?></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
