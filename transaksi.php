<?php
session_start();
require_once 'includes/koneksi.php';
requireLogin(); requireAdminOrKepala();
$page_title="Riwayat Transaksi"; $page_desc="Pantau semua transaksi barang masuk dan keluar";

$search  = sanitize($_GET['search']??'');
$jenis   = sanitize($_GET['jenis']??'semua');
$dari    = sanitize($_GET['dari']??date('Y-m-01'));
$sampai  = sanitize($_GET['sampai']??date('Y-m-d'));
$per_page= 10;
$page_num= max(1,(int)($_GET['p']??1));

$rows=[];
if($jenis==='semua'||$jenis==='masuk'){
    $q=$koneksi->query("SELECT 'Masuk' jenis,bm.no_penerimaan nomor,b.nama_barang,b.satuan,bm.jumlah,bm.tanggal_masuk tgl,COALESCE(s.nama_supplier,'—') pihak,u.nama_lengkap FROM barang_masuk bm JOIN barang b ON bm.id_barang=b.id_barang LEFT JOIN supplier s ON bm.id_supplier=s.id_supplier JOIN users u ON bm.id_user=u.id_user WHERE bm.tanggal_masuk BETWEEN '$dari' AND '$sampai'");
    while($r=$q->fetch_assoc()) $rows[]=$r;
}
if($jenis==='semua'||$jenis==='keluar'){
    $q=$koneksi->query("SELECT 'Keluar' jenis,bk.no_pengeluaran nomor,b.nama_barang,b.satuan,bk.jumlah,bk.tanggal_keluar tgl,COALESCE(bk.tujuan,'—') pihak,u.nama_lengkap FROM barang_keluar bk JOIN barang b ON bk.id_barang=b.id_barang JOIN users u ON bk.id_user=u.id_user WHERE bk.tanggal_keluar BETWEEN '$dari' AND '$sampai'");
    while($r=$q->fetch_assoc()) $rows[]=$r;
}
usort($rows,fn($a,$b)=>strcmp($b['tgl'],$a['tgl']));
if($search) $rows=array_values(array_filter($rows,fn($r)=>stripos($r['nama_barang'],$search)!==false||stripos($r['nomor'],$search)!==false));

$total    = count($rows);
$total_pg = max(1, ceil($total/$per_page));
$page_num = min($page_num, $total_pg);
$offset   = ($page_num-1)*$per_page;
$page_rows= array_slice($rows, $offset, $per_page);

include 'includes/header.php';
?>
<div class="card no-print">
  <div class="card-body">
    <form method="GET" style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr auto;gap:12px;align-items:end;">
      <div class="form-group" style="margin:0"><label>Jenis</label>
        <select name="jenis">
          <option value="semua"  <?=$jenis==='semua' ?'selected':''?>>Semua</option>
          <option value="masuk"  <?=$jenis==='masuk' ?'selected':''?>>Barang Masuk</option>
          <option value="keluar" <?=$jenis==='keluar'?'selected':''?>>Barang Keluar</option>
        </select>
      </div>
      <div class="form-group" style="margin:0"><label>Dari</label><input type="date" name="dari" value="<?=$dari?>"></div>
      <div class="form-group" style="margin:0"><label>Sampai</label><input type="date" name="sampai" value="<?=$sampai?>"></div>
      <div class="form-group" style="margin:0"><label>Cari Barang / No.</label><input type="text" name="search" placeholder="Nama barang / no. transaksi" value="<?=$search?>"></div>
      <button type="submit" class="btn btn-primary">🔍 Filter</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-head">
    <h3>🔄 Riwayat Transaksi</h3>
    <span><?=$total?> transaksi — Halaman <?=$page_num?>/<?=$total_pg?></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>No</th><th>Jenis</th><th>No. Transaksi</th><th>Nama Barang</th><th>Jumlah</th><th>Pihak</th><th>Tanggal</th><th>Dicatat Oleh</th></tr>
      </thead>
      <tbody>
        <?php if(empty($page_rows)): ?>
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:24px;">Tidak ada data.</td></tr>
        <?php endif; ?>
        <?php $no=$offset+1; foreach($page_rows as $r): ?>
        <tr>
          <td><?=$no++?></td>
          <td><?=$r['jenis']==='Masuk'?'<span class="badge badge-in">▲ Masuk</span>':'<span class="badge badge-out">▼ Keluar</span>'?></td>
          <td style="font-size:12px;"><?=sanitize($r['nomor'])?></td>
          <td><?=sanitize($r['nama_barang'])?></td>
          <td><strong><?=$r['jumlah']?></strong> <?=sanitize($r['satuan'])?></td>
          <td style="font-size:12px;"><?=sanitize($r['pihak'])?></td>
          <td><?=date('d/m/Y',strtotime($r['tgl']))?></td>
          <td style="font-size:12px;color:var(--muted);"><?=sanitize($r['nama_lengkap'])?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if($total_pg > 1): ?>
  <div class="pagination no-print">
    <?php $qs=http_build_query(['search'=>$search,'jenis'=>$jenis,'dari'=>$dari,'sampai'=>$sampai]); ?>
    <?php if($page_num>1): ?>
    <a class="page-btn" href="?<?=$qs?>&p=1">«</a>
    <a class="page-btn" href="?<?=$qs?>&p=<?=$page_num-1?>">‹ Prev</a>
    <?php endif; ?>
    <?php for($i=max(1,$page_num-2);$i<=min($total_pg,$page_num+2);$i++): ?>
    <a class="page-btn <?=$i==$page_num?'active':''?>" href="?<?=$qs?>&p=<?=$i?>"><?=$i?></a>
    <?php endfor; ?>
    <?php if($page_num<$total_pg): ?>
    <a class="page-btn" href="?<?=$qs?>&p=<?=$page_num+1?>">Next ›</a>
    <a class="page-btn" href="?<?=$qs?>&p=<?=$total_pg?>">»</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
