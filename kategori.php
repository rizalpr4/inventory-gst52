<?php
session_start();
require_once 'includes/koneksi.php';
requireLogin();
$page_title="Kategori Barang"; $page_desc="Kelola kategori barang tanpa perlu koding";

$pesan='';

// TAMBAH — semua role bisa tambah kategori
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='tambah'){
    $nama = sanitize($_POST['nama_kategori']);
    if(empty($nama)){
        $pesan='<div class="alert alert-danger">❌ Nama kategori tidak boleh kosong.</div>';
    } else {
        $stmt=$koneksi->prepare("INSERT INTO kategori(nama_kategori) VALUES(?)");
        $stmt->bind_param("s",$nama);
        $pesan=$stmt->execute()
            ?'<div class="alert alert-success">✅ Kategori berhasil ditambahkan.</div>'
            :'<div class="alert alert-danger">❌ Gagal: nama kategori mungkin sudah ada.</div>';
    }
}

// EDIT — semua role
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='edit'){
    $id   = (int)$_POST['id_kategori'];
    $nama = sanitize($_POST['nama_kategori']);
    $stmt=$koneksi->prepare("UPDATE kategori SET nama_kategori=? WHERE id_kategori=?");
    $stmt->bind_param("si",$nama,$id);
    $pesan=$stmt->execute()
        ?'<div class="alert alert-success">✅ Kategori berhasil diperbarui.</div>'
        :'<div class="alert alert-danger">❌ Gagal memperbarui.</div>';
}

// HAPUS — admin only
if(isset($_GET['hapus']) && isAdmin()){
    $id  = (int)$_GET['hapus'];
    $cek = $koneksi->query("SELECT COUNT(*) c FROM barang WHERE id_kategori=$id")->fetch_assoc()['c'];
    if($cek > 0)
        $pesan='<div class="alert alert-danger">❌ Kategori tidak bisa dihapus — masih digunakan oleh '.$cek.' barang.</div>';
    else {
        $koneksi->query("DELETE FROM kategori WHERE id_kategori=$id");
        $pesan='<div class="alert alert-success">✅ Kategori berhasil dihapus.</div>';
    }
}

$list = $koneksi->query("SELECT k.*,(SELECT COUNT(*) FROM barang WHERE id_kategori=k.id_kategori) as jml_barang FROM kategori k ORDER BY k.nama_kategori ASC");

include 'includes/header.php';
?>
<?= $pesan ?>

<div style="display:grid;grid-template-columns:1fr 1.8fr;gap:20px;">

  <!-- FORM TAMBAH -->
  <div>
    <div class="card">
      <div class="card-head"><h3>🏷️ Tambah Kategori Baru</h3></div>
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="aksi" value="tambah">
          <div class="form-group">
            <label>Nama Kategori <span style="color:var(--red)">*</span></label>
            <input type="text" name="nama_kategori" placeholder="Contoh: Auto Care" required>
          </div>
          <button type="submit" class="btn btn-primary" style="width:100%;">＋ Tambah Kategori</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h3>ℹ️ Panduan Penggunaan</h3></div>
      <div class="card-body" style="font-size:13px;color:var(--muted);line-height:1.8;">
        <p>Kategori digunakan untuk mengelompokkan barang di gudang.</p>
        <br>
        <p>✅ Tambah kategori baru dari form kiri.</p>
        <p>✏ Edit nama kategori yang sudah ada.</p>
        <p>🗑 Hapus kategori — hanya jika tidak ada barang yang menggunakannya.</p>
        <br>
        <p style="color:var(--primary);">💡 Setelah menambah kategori baru, kategori langsung tersedia di form Tambah Barang.</p>
      </div>
    </div>
  </div>

  <!-- DAFTAR KATEGORI -->
  <div class="card">
    <div class="card-head">
      <h3>🏷️ Daftar Kategori</h3>
      <span>Total: <?=$list->num_rows?> kategori</span>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>No</th><th>Nama Kategori</th><th>Jumlah Barang</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          <?php if($list->num_rows===0): ?>
          <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px;">Belum ada kategori.</td></tr>
          <?php endif; ?>
          <?php $no=1; while($r=$list->fetch_assoc()): ?>
          <tr>
            <td><?=$no++?></td>
            <td><strong><?=sanitize($r['nama_kategori'])?></strong></td>
            <td>
              <span style="font-size:15px;font-weight:700;"><?=$r['jml_barang']?></span>
              <span style="font-size:12px;color:var(--muted);"> barang</span>
            </td>
            <td>
              <div style="display:flex;gap:6px;">
                <button class="btn btn-accent btn-xs"
                  onclick="editKat(<?=$r['id_kategori']?>,'<?=sanitize($r['nama_kategori'])?>')">
                  ✏ Edit
                </button>
                <?php if(isAdmin()): ?>
                <a href="?hapus=<?=$r['id_kategori']?>"
                   class="btn btn-danger-soft btn-xs"
                   onclick="return confirm('Hapus kategori <?=sanitize($r['nama_kategori'])?>?')">🗑</a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- MODAL EDIT -->
<div class="modal-overlay" id="modal-edit">
  <div class="modal" style="width:400px;">
    <div class="modal-head">
      <h3>✏ Edit Kategori</h3>
      <button class="modal-close" onclick="closeModal('modal-edit')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="aksi" value="edit">
      <input type="hidden" name="id_kategori" id="e-id">
      <div class="modal-body">
        <div class="form-group">
          <label>Nama Kategori</label>
          <input type="text" name="nama_kategori" id="e-nama" required>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-edit')">Batal</button>
        <button type="submit" class="btn btn-primary">💾 Simpan</button>
      </div>
    </form>
  </div>
</div>

<script>
function editKat(id, nama){
  document.getElementById('e-id').value   = id;
  document.getElementById('e-nama').value = nama;
  openModal('modal-edit');
}
</script>
<?php include 'includes/footer.php'; ?>
