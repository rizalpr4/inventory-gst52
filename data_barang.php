<?php
session_start();
require_once 'includes/koneksi.php';
requireLogin();
$page_title="Data Barang"; $page_desc="Daftar dan pengelolaan data master barang";

$pesan='';

// TAMBAH - staf_gudang
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='tambah' && isStaf()){
    $kode = sanitize($_POST['kode_barang']);
    $nama = sanitize($_POST['nama_barang']);
    $idk  = (int)$_POST['id_kategori'];
    $ukur = sanitize($_POST['ukuran']);
    $sat  = sanitize($_POST['satuan']);
    $stok = (int)$_POST['stok'];
    $min  = (int)$_POST['stok_minimum'];
    $ket  = sanitize($_POST['keterangan']);
    $stmt = $koneksi->prepare("INSERT INTO barang(kode_barang,nama_barang,id_kategori,ukuran,satuan,stok,stok_minimum,keterangan) VALUES(?,?,?,?,?,?,?,?)");
    $stmt->bind_param("ssissiis",$kode,$nama,$idk,$ukur,$sat,$stok,$min,$ket);
    $pesan = $stmt->execute()
        ? '<div class="alert alert-success">✅ Barang berhasil ditambahkan.</div>'
        : '<div class="alert alert-danger">❌ Gagal: kode barang mungkin sudah ada.</div>';
}

// EDIT - staf_gudang
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='edit' && isStaf()){
    $id   = (int)$_POST['id_barang'];
    $nama = sanitize($_POST['nama_barang']);
    $idk  = (int)$_POST['id_kategori'];
    $ukur = sanitize($_POST['ukuran']);
    $sat  = sanitize($_POST['satuan']);
    $min  = (int)$_POST['stok_minimum'];
    $ket  = sanitize($_POST['keterangan']);
    $stmt = $koneksi->prepare("UPDATE barang SET nama_barang=?,id_kategori=?,ukuran=?,satuan=?,stok_minimum=?,keterangan=? WHERE id_barang=?");
    $stmt->bind_param("sissisi",$nama,$idk,$ukur,$sat,$min,$ket,$id);
    $pesan = $stmt->execute()
        ? '<div class="alert alert-success">✅ Data barang berhasil diperbarui.</div>'
        : '<div class="alert alert-danger">❌ Gagal memperbarui data.</div>';
}

// HAPUS - admin only
if(isset($_GET['hapus']) && isAdmin()){
    $id  = (int)$_GET['hapus'];
    $cek = $koneksi->query("SELECT (SELECT COUNT(*) FROM barang_masuk WHERE id_barang=$id)+(SELECT COUNT(*) FROM barang_keluar WHERE id_barang=$id) c")->fetch_assoc()['c'];
    if($cek > 0)
        $pesan = '<div class="alert alert-danger">❌ Tidak bisa dihapus — barang memiliki riwayat transaksi.</div>';
    else {
        $koneksi->query("DELETE FROM barang WHERE id_barang=$id");
        $pesan = '<div class="alert alert-success">✅ Barang berhasil dihapus.</div>';
    }
}

// PAGINATION
$per_page = 10;
$page_num = max(1,(int)($_GET['p']??1));
$offset   = ($page_num-1)*$per_page;
$search   = sanitize($_GET['search']??'');
$fkat     = (int)($_GET['kat']??0);

$where = "WHERE 1=1";
if($search) $where .= " AND (b.nama_barang LIKE '%$search%' OR b.kode_barang LIKE '%$search%')";
if($fkat)   $where .= " AND b.id_kategori=$fkat";

$total_q  = $koneksi->query("SELECT COUNT(*) c FROM barang b $where")->fetch_assoc()['c'];
$total_pg = ceil($total_q/$per_page);
$list     = $koneksi->query("SELECT b.*,k.nama_kategori FROM barang b JOIN kategori k ON b.id_kategori=k.id_kategori $where ORDER BY b.id_barang ASC LIMIT $per_page OFFSET $offset");
$kats     = $koneksi->query("SELECT * FROM kategori ORDER BY nama_kategori");

include 'includes/header.php';
?>
<?= $pesan ?>

<div class="toolbar">
  <div class="toolbar-left">
    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
      <div class="search-box"><span>🔍</span>
        <input type="text" name="search" placeholder="Cari nama / kode barang..." value="<?= $search ?>">
      </div>
      <select name="kat" onchange="this.form.submit()" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:6px;font-size:13px;background:var(--input-bg);color:var(--text);outline:none;">
        <option value="">Semua Kategori</option>
        <?php $kats->data_seek(0); while($k=$kats->fetch_assoc()): ?>
        <option value="<?=$k['id_kategori']?>" <?=$fkat==$k['id_kategori']?'selected':''?>><?=sanitize($k['nama_kategori'])?></option>
        <?php endwhile; ?>
      </select>
      <button type="submit" class="btn btn-outline">Cari</button>
      <?php if($search||$fkat): ?><a href="data_barang.php" class="btn btn-outline">✕ Reset</a><?php endif; ?>
    </form>
  </div>
  <?php if(isStaf()): ?>
  <button class="btn btn-primary" onclick="openModal('modal-tambah')">＋ Tambah Barang</button>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-head">
    <h3>📦 Daftar Barang</h3>
    <span>Total: <?= $total_q ?> item — Halaman <?= $page_num ?>/<?= max(1,$total_pg) ?></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>No</th><th>Kode Barang</th><th>Nama Barang</th><th>Kategori</th>
          <th>Ukuran</th><th>Satuan</th><th>Stok</th><th>Min</th>
          <th style="min-width:150px;">Persentase Stok</th><th>Status</th>
          <?php if(isStaf()||isAdmin()): ?><th>Aksi</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php $no=($page_num-1)*$per_page+1; while($r=$list->fetch_assoc()): $s=getStatusStok($r['stok'],$r['stok_minimum']); ?>
        <tr>
          <td><?= $no++ ?></td>
          <td><span class="code-badge"><?= sanitize($r['kode_barang']) ?></span></td>
          <td><strong><?= sanitize($r['nama_barang']) ?></strong></td>
          <td><?= sanitize($r['nama_kategori']) ?></td>
          <td><?= sanitize($r['ukuran']??'—') ?></td>
          <td><?= sanitize($r['satuan']) ?></td>
          <td><strong style="font-size:15px;"><?= $r['stok'] ?></strong></td>
          <td style="color:var(--muted);"><?= $r['stok_minimum'] ?></td>
          <td>
            <div class="prog-wrap">
              <div class="prog-bar"><div class="prog-fill" style="width:<?= $s['pct'] ?>%;background:<?= $s['color'] ?>;"></div></div>
              <span class="prog-val" style="color:<?= $s['color'] ?>"><?= $s['pct'] ?>%</span>
            </div>
          </td>
          <td><span class="badge <?= $s['class'] ?>"><?= $s['label'] ?></span></td>
          <?php if(isStaf()||isAdmin()): ?>
          <td>
            <div style="display:flex;gap:5px;">
              <?php if(isStaf()): ?>
              <button class="btn btn-accent btn-xs" onclick='editBarang(<?= htmlspecialchars(json_encode($r)) ?>)'>✏ Edit</button>
              <?php endif; ?>
              <?php if(isAdmin()): ?>
              <a href="?hapus=<?= $r['id_barang'] ?>&search=<?= urlencode($search) ?>&kat=<?= $fkat ?>&p=<?= $page_num ?>"
                 class="btn btn-danger-soft btn-xs"
                 onclick="return confirm('Hapus barang ini?')">🗑</a>
              <?php endif; ?>
            </div>
          </td>
          <?php endif; ?>
        </tr>
        <?php endwhile; ?>
        <?php if($total_q===0): ?>
        <tr><td colspan="11" style="text-align:center;color:var(--muted);padding:28px;">Tidak ada data barang.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- PAGINATION -->
  <?php if($total_pg > 1): ?>
  <div class="pagination no-print">
    <?php
    $qs = http_build_query(['search'=>$search,'kat'=>$fkat]);
    ?>
    <?php if($page_num>1): ?>
    <a class="page-btn" href="?<?= $qs ?>&p=1">«</a>
    <a class="page-btn" href="?<?= $qs ?>&p=<?= $page_num-1 ?>">‹ Prev</a>
    <?php endif; ?>

    <?php for($i=max(1,$page_num-2);$i<=min($total_pg,$page_num+2);$i++): ?>
    <a class="page-btn <?= $i==$page_num?'active':'' ?>" href="?<?= $qs ?>&p=<?= $i ?>"><?= $i ?></a>
    <?php endfor; ?>

    <?php if($page_num<$total_pg): ?>
    <a class="page-btn" href="?<?= $qs ?>&p=<?= $page_num+1 ?>">Next ›</a>
    <a class="page-btn" href="?<?= $qs ?>&p=<?= $total_pg ?>">»</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<?php if(isStaf()): ?>
<!-- MODAL TAMBAH -->
<div class="modal-overlay" id="modal-tambah">
  <div class="modal">
    <div class="modal-head">
      <h3>＋ Tambah Barang Baru</h3>
      <button class="modal-close" onclick="closeModal('modal-tambah')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="aksi" value="tambah">
      <div class="modal-body">
        <div class="alert alert-info" style="font-size:12px;">
          💡 Kode barang diisi manual. Format saran: <strong>[KAT]-[NAMA]-[UKURAN]</strong><br>
          Contoh: <code>IND-MK-400ML</code> atau <code>HLC-DI-1LTR</code>
        </div>
        <div class="form-grid-2">
          <div class="form-group">
            <label>Kode Barang <span style="color:var(--red)">*</span></label>
            <input type="text" name="kode_barang" placeholder="Contoh: IND-MK-400ML" required style="text-transform:uppercase;" oninput="this.value=this.value.toUpperCase()">
          </div>
          <div class="form-group">
            <label>Kategori <span style="color:var(--red)">*</span>
              <a href="kategori.php" target="_blank" style="font-size:10px;color:var(--primary);text-transform:none;font-weight:400;margin-left:6px;">＋ Tambah Kategori</a>
            </label>
            <select name="id_kategori" required>
              <option value="">-- Pilih Kategori --</option>
              <?php $kats->data_seek(0); while($k=$kats->fetch_assoc()): ?>
              <option value="<?= $k['id_kategori'] ?>"><?= sanitize($k['nama_kategori']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label>Nama Barang <span style="color:var(--red)">*</span></label>
          <input type="text" name="nama_barang" placeholder="Nama lengkap produk" required>
        </div>
        <div class="form-grid-3">
          <div class="form-group">
            <label>Ukuran <span style="color:var(--red)">*</span></label>
            <input type="text" name="ukuran" placeholder="400ML / 1LTR / 500ML" required oninput="this.value=this.value.toUpperCase()">
          </div>
          <div class="form-group">
            <label>Satuan <span style="color:var(--red)">*</span></label>
            <select name="satuan" required>
              <option>Kaleng</option><option>Botol</option>
              <option>Pcs</option><option>Kardus</option><option>Liter</option>
            </select>
          </div>
          <div class="form-group">
            <label>Stok Awal</label>
            <input type="number" name="stok" value="0" min="0" required>
          </div>
        </div>
        <div class="form-group">
          <label>Stok Minimum</label>
          <input type="number" name="stok_minimum" value="10" min="1" required>
        </div>
        <div class="form-group">
          <label>Keterangan</label>
          <textarea name="keterangan" placeholder="Opsional"></textarea>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah')">Batal</button>
        <button type="submit" class="btn btn-primary">💾 Simpan Barang</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL EDIT -->
<div class="modal-overlay" id="modal-edit">
  <div class="modal">
    <div class="modal-head">
      <h3>✏ Edit Data Barang</h3>
      <button class="modal-close" onclick="closeModal('modal-edit')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="aksi" value="edit">
      <input type="hidden" name="id_barang" id="e-id">
      <div class="modal-body">
        <div class="form-grid-2">
          <div class="form-group">
            <label>Kode Barang</label>
            <input type="text" id="e-kode" readonly>
          </div>
          <div class="form-group">
            <label>Kategori</label>
            <select name="id_kategori" id="e-kat" required>
              <?php $kats->data_seek(0); while($k=$kats->fetch_assoc()): ?>
              <option value="<?= $k['id_kategori'] ?>"><?= sanitize($k['nama_kategori']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label>Nama Barang</label>
          <input type="text" name="nama_barang" id="e-nama" required>
        </div>
        <div class="form-grid-3">
          <div class="form-group">
            <label>Ukuran</label>
            <input type="text" name="ukuran" id="e-ukuran" oninput="this.value=this.value.toUpperCase()">
          </div>
          <div class="form-group">
            <label>Satuan</label>
            <select name="satuan" id="e-satuan">
              <option>Kaleng</option><option>Botol</option>
              <option>Pcs</option><option>Kardus</option><option>Liter</option>
            </select>
          </div>
          <div class="form-group">
            <label>Stok Minimum</label>
            <input type="number" name="stok_minimum" id="e-min" min="1" required>
          </div>
        </div>
        <div class="form-group">
          <label>Keterangan</label>
          <textarea name="keterangan" id="e-ket"></textarea>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-edit')">Batal</button>
        <button type="submit" class="btn btn-primary">💾 Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<script>
function editBarang(d){
  document.getElementById('e-id').value    = d.id_barang;
  document.getElementById('e-kode').value  = d.kode_barang;
  document.getElementById('e-nama').value  = d.nama_barang;
  document.getElementById('e-ukuran').value= d.ukuran||'';
  document.getElementById('e-min').value   = d.stok_minimum;
  document.getElementById('e-ket').value   = d.keterangan||'';
  document.getElementById('e-kat').value   = d.id_kategori;
  const s=document.getElementById('e-satuan');
  for(let o of s.options) if(o.value===d.satuan) o.selected=true;
  openModal('modal-edit');
}
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
