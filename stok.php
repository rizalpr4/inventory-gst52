<?php
session_start();
require_once 'includes/koneksi.php';
requireLogin();
$page_title="Pemantauan Stok"; $page_desc="Status stok real-time seluruh barang";

$pesan='';

// EDIT STOK MINIMUM — kepala gudang dan admin
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='edit_min' && isAdminOrKepala()){
    $id  = (int)$_POST['id_barang'];
    $min = (int)$_POST['stok_minimum'];
    if($min < 1){
        $pesan='<div class="alert alert-danger">❌ Stok minimum harus minimal 1.</div>';
    } else {
        $koneksi->query("UPDATE barang SET stok_minimum=$min WHERE id_barang=$id");
        $pesan='<div class="alert alert-success">✅ Stok minimum berhasil diperbarui.</div>';
    }
}

$filter = sanitize($_GET['status']??'');
$search = sanitize($_GET['search']??'');
$fkat   = (int)($_GET['kat']??0);

$where = "WHERE 1=1";
if($search) $where .= " AND (b.nama_barang LIKE '%$search%' OR b.kode_barang LIKE '%$search%')";
if($fkat)   $where .= " AND b.id_kategori=$fkat";
if($filter==='aman')    $where .= " AND b.stok > b.stok_minimum*2";
if($filter==='menipis') $where .= " AND b.stok > b.stok_minimum AND b.stok <= b.stok_minimum*2";
if($filter==='kritis')  $where .= " AND b.stok > 0 AND b.stok <= b.stok_minimum";
if($filter==='habis')   $where .= " AND b.stok = 0";

$list    = $koneksi->query("SELECT b.*,k.nama_kategori FROM barang b JOIN kategori k ON b.id_kategori=k.id_kategori $where ORDER BY b.stok ASC");
$kats    = $koneksi->query("SELECT * FROM kategori ORDER BY nama_kategori");
$s_aman  = $koneksi->query("SELECT COUNT(*) c FROM barang WHERE stok > stok_minimum*2")->fetch_assoc()['c'];
$s_tipis = $koneksi->query("SELECT COUNT(*) c FROM barang WHERE stok > stok_minimum AND stok <= stok_minimum*2")->fetch_assoc()['c'];
$s_kritis= $koneksi->query("SELECT COUNT(*) c FROM barang WHERE stok > 0 AND stok <= stok_minimum")->fetch_assoc()['c'];
$s_habis = $koneksi->query("SELECT COUNT(*) c FROM barang WHERE stok = 0")->fetch_assoc()['c'];

include 'includes/header.php';
?>
<style>
.sum-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px;}
.sum-card{background:var(--card-bg);border-radius:var(--radius);padding:16px 18px;border:1px solid var(--border);box-shadow:var(--shadow-sm);display:flex;align-items:center;gap:12px;cursor:pointer;text-decoration:none;transition:all 0.15s;border-top:3px solid transparent;}
.sum-card:hover,.sum-card.active{box-shadow:var(--shadow-md);transform:translateY(-1px);}
.sum-icon-b{width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;}
.c-aman  {border-top-color:var(--green-mid);}  .c-aman .sum-icon-b  {background:var(--green-lt);}  .c-aman .sum-num  {color:var(--green-mid);}
.c-tipis {border-top-color:#F9A825;}           .c-tipis .sum-icon-b {background:#FFF8E1;}           .c-tipis .sum-num {color:#F9A825;}
.c-kritis{border-top-color:var(--red-mid);}    .c-kritis .sum-icon-b{background:var(--red-lt);}    .c-kritis .sum-num{color:var(--red-mid);}
.c-habis {border-top-color:#757575;}           .c-habis .sum-icon-b {background:var(--table-head);} .c-habis .sum-num {color:#757575;}
.sum-num{font-size:30px;font-weight:800;line-height:1;}
.sum-lbl{font-size:12px;color:var(--muted);margin-top:2px;}
</style>

<?= $pesan ?>

<div class="sum-grid">
  <a class="sum-card c-aman  <?=$filter==='aman'   ?'active':''?>" href="?status=aman">
    <div class="sum-icon-b">✅</div><div><div class="sum-num"><?=$s_aman?></div><div class="sum-lbl">Stok Aman</div></div>
  </a>
  <a class="sum-card c-tipis <?=$filter==='menipis'?'active':''?>" href="?status=menipis">
    <div class="sum-icon-b">⚠️</div><div><div class="sum-num"><?=$s_tipis?></div><div class="sum-lbl">Stok Menipis</div></div>
  </a>
  <a class="sum-card c-kritis <?=$filter==='kritis'?'active':''?>" href="?status=kritis">
    <div class="sum-icon-b">🚨</div><div><div class="sum-num"><?=$s_kritis?></div><div class="sum-lbl">Stok Kritis</div></div>
  </a>
  <a class="sum-card c-habis <?=$filter==='habis' ?'active':''?>" href="?status=habis">
    <div class="sum-icon-b">❌</div><div><div class="sum-num"><?=$s_habis?></div><div class="sum-lbl">Stok Habis</div></div>
  </a>
</div>

<div class="toolbar no-print">
  <div class="toolbar-left">
    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
      <input type="hidden" name="status" value="<?=$filter?>">
      <div class="search-box"><span>🔍</span>
        <input type="text" name="search" placeholder="Cari nama / kode barang..." value="<?=$search?>">
      </div>
      <select name="kat" onchange="this.form.submit()" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:6px;font-size:13px;background:var(--input-bg);color:var(--text);outline:none;">
        <option value="">Semua Kategori</option>
        <?php while($k=$kats->fetch_assoc()): ?>
        <option value="<?=$k['id_kategori']?>" <?=$fkat==$k['id_kategori']?'selected':''?>><?=sanitize($k['nama_kategori'])?></option>
        <?php endwhile; ?>
      </select>
      <button type="submit" class="btn btn-outline">Cari</button>
      <?php if($filter||$search||$fkat): ?><a href="stok.php" class="btn btn-outline">✕ Reset</a><?php endif; ?>
    </form>
  </div>
  <div style="display:flex;gap:8px;">
    <a href="stok.php" class="btn btn-outline">🔄 Semua</a>
    <button class="btn btn-outline" onclick="window.print()">🖨 Cetak Stok</button>
  </div>
</div>

<!-- Print Header -->
<div id="print-header">
  <h2>LAPORAN STOK BARANG — CV. GLOBAL STAR TEKNINDO</h2>
  <p>Dicetak oleh: <?=sanitize($_SESSION['nama_lengkap'])?> &nbsp;|&nbsp; Tanggal: <?=date('d/m/Y H:i')?>
  <?php if($filter): ?>&nbsp;|&nbsp; Filter: <?=strtoupper($filter)?><?php endif; ?></p>
</div>

<div class="card">
  <div class="card-head">
    <h3>📊 Status Stok Seluruh Barang</h3>
    <span>Ditampilkan: <?=$list->num_rows?> item — <?=date('d/m/Y H:i')?></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>No</th><th>Kode Barang</th><th>Nama Barang</th><th>Kategori</th>
          <th>Ukuran</th><th>Satuan</th><th>Stok</th>
          <th>Min. Stok</th>
          <th style="min-width:160px;">Persentase Stok</th>
          <th>Status</th>
          <?php if(isAdminOrKepala()): ?><th class="no-print">Aksi</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php $no=1; while($r=$list->fetch_assoc()): $s=getStatusStok($r['stok'],$r['stok_minimum']); ?>
        <tr>
          <td><?=$no++?></td>
          <td><span class="code-badge"><?=sanitize($r['kode_barang'])?></span></td>
          <td><strong><?=sanitize($r['nama_barang'])?></strong></td>
          <td><?=sanitize($r['nama_kategori'])?></td>
          <td><?=sanitize($r['ukuran']??'—')?></td>
          <td><?=sanitize($r['satuan'])?></td>
          <td><span style="font-size:16px;font-weight:800;"><?=$r['stok']?></span></td>
          <td>
            <span id="min-val-<?=$r['id_barang']?>"><?=$r['stok_minimum']?></span>
          </td>
          <td>
            <div class="prog-wrap">
              <div class="prog-bar"><div class="prog-fill" style="width:<?=$s['pct']?>%;background:<?=$s['color']?>;"></div></div>
              <span class="prog-val" style="color:<?=$s['color']?>"><?=$s['pct']?>%</span>
            </div>
          </td>
          <td><span class="badge <?=$s['class']?>"><?=$s['label']?></span></td>
          <?php if(isAdminOrKepala()): ?>
          <td class="no-print">
            <button class="btn btn-accent btn-xs"
              onclick="editMin(<?=$r['id_barang']?>,'<?=sanitize($r['nama_barang'])?>',<?=$r['stok_minimum']?>)">
              ✏ Edit Min.
            </button>
          </td>
          <?php endif; ?>
        </tr>
        <?php endwhile; ?>
        <?php if($list->num_rows===0): ?>
        <tr><td colspan="11" style="text-align:center;color:var(--muted);padding:30px;">Tidak ada data.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- MODAL EDIT STOK MINIMUM -->
<?php if(isAdminOrKepala()): ?>
<div class="modal-overlay" id="modal-edit-min">
  <div class="modal" style="width:400px;">
    <div class="modal-head">
      <h3>✏ Edit Stok Minimum</h3>
      <button class="modal-close" onclick="closeModal('modal-edit-min')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="aksi" value="edit_min">
      <input type="hidden" name="id_barang" id="em-id">
      <div class="modal-body">
        <div class="alert alert-info" style="font-size:12px;">
          Stok minimum digunakan sebagai batas peringatan stok. Ketika stok ≤ minimum, status menjadi <strong>Kritis</strong>.
        </div>
        <div class="form-group">
          <label>Nama Barang</label>
          <input type="text" id="em-nama" readonly>
        </div>
        <div class="form-group">
          <label>Stok Minimum Baru <span style="color:var(--red)">*</span></label>
          <input type="number" name="stok_minimum" id="em-min" min="1" required>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-edit-min')">Batal</button>
        <button type="submit" class="btn btn-primary">💾 Simpan</button>
      </div>
    </form>
  </div>
</div>
<script>
function editMin(id, nama, min){
  document.getElementById('em-id').value   = id;
  document.getElementById('em-nama').value = nama;
  document.getElementById('em-min').value  = min;
  openModal('modal-edit-min');
}
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
