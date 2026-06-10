<?php
session_start();
require_once 'includes/koneksi.php';
requireLogin();
$page_title="Laporan Inventori"; $page_desc="Laporan barang masuk, keluar, dan rekap stok";

$jenis  = sanitize($_GET['jenis']  ?? 'semua');
$dari   = sanitize($_GET['dari']   ?? date('Y-m-01'));
$sampai = sanitize($_GET['sampai'] ?? date('Y-m-d'));

$rows=[];
if($jenis==='semua'||$jenis==='masuk'){
    $q=$koneksi->query("SELECT 'Masuk' jenis,bm.no_penerimaan nomor,b.nama_barang,b.satuan,bm.jumlah,bm.tanggal_masuk tgl,COALESCE(s.nama_supplier,'—') pihak FROM barang_masuk bm JOIN barang b ON bm.id_barang=b.id_barang LEFT JOIN supplier s ON bm.id_supplier=s.id_supplier WHERE bm.tanggal_masuk BETWEEN '$dari' AND '$sampai'");
    while($r=$q->fetch_assoc()) $rows[]=$r;
}
if($jenis==='semua'||$jenis==='keluar'){
    $q=$koneksi->query("SELECT 'Keluar' jenis,bk.no_pengeluaran nomor,b.nama_barang,b.satuan,bk.jumlah,bk.tanggal_keluar tgl,COALESCE(bk.tujuan,'—') pihak FROM barang_keluar bk JOIN barang b ON bk.id_barang=b.id_barang WHERE bk.tanggal_keluar BETWEEN '$dari' AND '$sampai'");
    while($r=$q->fetch_assoc()) $rows[]=$r;
}
usort($rows,fn($a,$b)=>strcmp($b['tgl'],$a['tgl']));

$tmp=$koneksi->query("SELECT b.*,k.nama_kategori,COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang=b.id_barang AND tanggal_masuk BETWEEN '$dari' AND '$sampai'),0) total_masuk,COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang=b.id_barang AND tanggal_keluar BETWEEN '$dari' AND '$sampai'),0) total_keluar FROM barang b JOIN kategori k ON b.id_kategori=k.id_kategori ORDER BY b.nama_barang")->fetch_all(MYSQLI_ASSOC);

$tot_masuk =array_sum(array_map(fn($r)=>$r['jenis']==='Masuk' ?$r['jumlah']:0,$rows));
$tot_keluar=array_sum(array_map(fn($r)=>$r['jenis']==='Keluar'?$r['jumlah']:0,$rows));
$tot_stok  =array_sum(array_column($tmp,'stok'));

include 'includes/header.php';
?>
<style>
@media print{
  .sidebar,.topbar,.no-print{display:none!important;}
  .main{margin-left:0!important;}
  .content{padding:0!important;}
  body{background:white;color:black;}
  .card{box-shadow:none;border:1px solid #ccc;}
  td,th{border:1px solid #999!important;padding:6px 10px!important;color:#000!important;}
  #print-kop{display:block!important;}
}
#print-kop{display:none;padding:0 0 12px;border-bottom:2px solid #000;margin-bottom:16px;}
#print-kop h2{font-size:15px;font-weight:800;color:#000;}
#print-kop p{font-size:11px;color:#555;margin-top:4px;}
.stat-row{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px;}
.stat-box{background:var(--card-bg);border-radius:var(--radius);padding:16px 18px;border:1px solid var(--border);text-align:center;}
.stat-box .sv{font-size:28px;font-weight:800;line-height:1;}
.stat-box .sl{font-size:12px;color:var(--muted);margin-top:3px;}
</style>

<div class="card no-print">
  <div class="card-body">
    <form method="GET" style="display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:14px;align-items:end;">
      <div class="form-group" style="margin:0"><label>Jenis Laporan</label>
        <select name="jenis">
          <option value="semua"  <?=$jenis==='semua' ?'selected':''?>>Semua Transaksi</option>
          <option value="masuk"  <?=$jenis==='masuk' ?'selected':''?>>Barang Masuk</option>
          <option value="keluar" <?=$jenis==='keluar'?'selected':''?>>Barang Keluar</option>
          <option value="stok"   <?=$jenis==='stok'  ?'selected':''?>>Rekap Stok</option>
        </select>
      </div>
      <div class="form-group" style="margin:0"><label>Dari Tanggal</label><input type="date" name="dari" value="<?=$dari?>"></div>
      <div class="form-group" style="margin:0"><label>Sampai Tanggal</label><input type="date" name="sampai" value="<?=$sampai?>"></div>
      <button type="submit" class="btn btn-primary">🔍 Tampilkan</button>
    </form>
  </div>
</div>

<div id="area-cetak">
  <div id="print-kop">
    <h2>LAPORAN INVENTORI — CV. GLOBAL STAR TEKNINDO CIBINONG</h2>
    <p>Jenis: <?=strtoupper($jenis)?> &nbsp;|&nbsp; Periode: <?=date('d/m/Y',strtotime($dari))?> s/d <?=date('d/m/Y',strtotime($sampai))?> &nbsp;|&nbsp; Dicetak: <?=date('d/m/Y H:i')?> &nbsp;|&nbsp; Oleh: <?=sanitize($_SESSION['nama_lengkap'])?></p>
  </div>

  <div class="stat-row no-print">
    <div class="stat-box"><div class="sv" style="color:var(--text);"><?=count($tmp)?></div><div class="sl">Jenis Barang</div></div>
    <div class="stat-box"><div class="sv" style="color:var(--green-mid);"><?=$tot_stok?></div><div class="sl">Total Stok</div></div>
    <div class="stat-box"><div class="sv" style="color:#F9A825;"><?=$tot_masuk?></div><div class="sl">Total Masuk</div></div>
    <div class="stat-box"><div class="sv" style="color:var(--red-mid);"><?=$tot_keluar?></div><div class="sl">Total Keluar</div></div>
  </div>

  <?php if($jenis!=='stok'): ?>
  <div class="card">
    <div class="card-head">
      <h3>📋 Laporan Transaksi — <?=date('d/m/Y',strtotime($dari))?> s/d <?=date('d/m/Y',strtotime($sampai))?></h3>
      <div class="no-print" style="display:flex;gap:8px;">
        <button class="btn btn-accent btn-sm" onclick="exportPDF()">📄 Export PDF</button>
        <button class="btn btn-outline btn-sm" onclick="window.print()">🖨 Cetak</button>
      </div>
    </div>
    <div class="table-wrap">
      <table id="tbl-trx">
        <thead><tr><th>No</th><th>Tanggal</th><th>No. Transaksi</th><th>Nama Barang</th><th>Jenis</th><th>Jumlah</th><th>Pihak</th></tr></thead>
        <tbody>
          <?php if(empty($rows)): ?>
          <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:24px;">Tidak ada transaksi pada periode ini.</td></tr>
          <?php endif; ?>
          <?php $no=1; foreach($rows as $r): ?>
          <tr>
            <td><?=$no++?></td>
            <td><?=date('d/m/Y',strtotime($r['tgl']))?></td>
            <td style="font-size:12px;"><?=sanitize($r['nomor'])?></td>
            <td><?=sanitize($r['nama_barang'])?></td>
            <td><?=$r['jenis']==='Masuk'?'<span class="badge badge-in">▲ Masuk</span>':'<span class="badge badge-out">▼ Keluar</span>'?></td>
            <td><strong><?=$r['jumlah']?></strong> <?=sanitize($r['satuan'])?></td>
            <td style="font-size:12px;"><?=sanitize($r['pihak'])?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <?php if(!empty($rows)): ?>
        <tfoot>
          <tr>
            <td colspan="5" style="text-align:right;">TOTAL PERIODE</td>
            <td colspan="2">Masuk: <strong><?=$tot_masuk?></strong> &nbsp;|&nbsp; Keluar: <strong><?=$tot_keluar?></strong> &nbsp;|&nbsp; <?=count($rows)?> transaksi</td>
          </tr>
        </tfoot>
        <?php endif; ?>
      </table>
    </div>
  </div>
  <?php else: ?>
  <div class="card">
    <div class="card-head">
      <h3>📦 Rekap Stok Barang — Per <?=date('d/m/Y')?></h3>
      <div class="no-print" style="display:flex;gap:8px;">
        <button class="btn btn-accent btn-sm" onclick="exportPDFStok()">📄 Export PDF</button>
        <button class="btn btn-outline btn-sm" onclick="window.print()">🖨 Cetak</button>
      </div>
    </div>
    <div class="table-wrap">
      <table id="tbl-stok">
        <thead><tr><th>No</th><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Satuan</th><th>Masuk</th><th>Keluar</th><th>Stok Kini</th><th>Status</th></tr></thead>
        <tbody>
          <?php $no=1; foreach($tmp as $r): $s=getStatusStok($r['stok'],$r['stok_minimum']); ?>
          <tr>
            <td><?=$no++?></td>
            <td><span class="code-badge"><?=sanitize($r['kode_barang'])?></span></td>
            <td><?=sanitize($r['nama_barang'])?></td>
            <td><?=sanitize($r['nama_kategori'])?></td>
            <td><?=sanitize($r['satuan'])?></td>
            <td style="color:var(--green-mid);font-weight:600;">+<?=$r['total_masuk']?></td>
            <td style="color:var(--red-mid);font-weight:600;">-<?=$r['total_keluar']?></td>
            <td><strong style="font-size:15px;"><?=$r['stok']?></strong></td>
            <td><span class="badge <?=$s['class']?>"><?=$s['label']?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
function exportPDF(){
  const {jsPDF}=window.jspdf,doc=new jsPDF({orientation:'landscape'});
  doc.setFontSize(13);doc.setFont(undefined,'bold');
  doc.text('LAPORAN INVENTORI \u2014 CV. GLOBAL STAR TEKNINDO CIBINONG',14,14);
  doc.setFontSize(9);doc.setFont(undefined,'normal');
  doc.text('Periode: <?=$dari?> s/d <?=$sampai?> | Dicetak: <?=date('d/m/Y H:i')?> | Oleh: <?=sanitize($_SESSION['nama_lengkap'])?>',14,21);
  const rows=[];
  document.querySelectorAll('#tbl-trx tbody tr').forEach(tr=>{
    const c=tr.querySelectorAll('td');
    if(c.length>1) rows.push([c[0].textContent,c[1].textContent,c[2].textContent,c[3].textContent,c[4].textContent.trim(),c[5].textContent.trim(),c[6].textContent]);
  });
  doc.autoTable({head:[['No','Tanggal','No. Transaksi','Nama Barang','Jenis','Jumlah','Pihak']],body:rows,startY:26,styles:{fontSize:9},headStyles:{fillColor:[21,101,192]}});
  doc.save('laporan-<?=$jenis?>-<?=$dari?>-<?=$sampai?>.pdf');
}
function exportPDFStok(){
  const {jsPDF}=window.jspdf,doc=new jsPDF({orientation:'landscape'});
  doc.setFontSize(13);doc.setFont(undefined,'bold');
  doc.text('REKAP STOK BARANG \u2014 CV. GLOBAL STAR TEKNINDO CIBINONG',14,14);
  doc.setFontSize(9);doc.setFont(undefined,'normal');
  doc.text('Per Tanggal: <?=date('d/m/Y')?> | Dicetak oleh: <?=sanitize($_SESSION['nama_lengkap'])?>',14,21);
  const rows=[];
  document.querySelectorAll('#tbl-stok tbody tr').forEach(tr=>{
    const c=tr.querySelectorAll('td');
    if(c.length>1) rows.push(Array.from(c).map(x=>x.textContent.trim()));
  });
  doc.autoTable({head:[['No','Kode','Nama Barang','Kategori','Satuan','Masuk','Keluar','Stok','Status']],body:rows,startY:26,styles:{fontSize:9},headStyles:{fillColor:[21,101,192]}});
  doc.save('rekap-stok-<?=date('Ymd')?>.pdf');
}
</script>
<?php include 'includes/footer.php'; ?>
