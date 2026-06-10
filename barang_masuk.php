<?php
session_start();
require_once 'includes/koneksi.php';
requireLogin();
if(!isStaf()) redirect('index.php?err=akses'); // Hanya Staf Gudang yang bisa input barang masuk
$page_title="Barang Masuk"; $page_desc="Pencatatan penerimaan barang — Staf Gudang";

$pesan=''; $data_tersimpan=null;

if($_SERVER['REQUEST_METHOD']==='POST'){
    $id_b = (int)$_POST['id_barang'];
    $id_s = (int)($_POST['id_supplier']??0) ?: null;
    $jml  = (int)$_POST['jumlah'];
    $tgl  = sanitize($_POST['tanggal_masuk']);
    $sj   = sanitize($_POST['no_surat_jalan']);
    $ket  = sanitize($_POST['keterangan']);
    $no   = generateKodeMasuk($koneksi);

    // Upload dokumen
    $dok = null;
    if(!empty($_FILES['dokumen']['name'])){
        $dok = uploadDokumen($_FILES['dokumen'], 'MSK');
        if($dok === false){
            $pesan = '<div class="alert alert-danger">❌ File dokumen tidak valid. Harus PDF/JPG/PNG, maks 5MB.</div>';
            $jml   = 0; // prevent save
        }
    }

    if($jml <= 0 && empty($pesan)){
        $pesan = '<div class="alert alert-danger">❌ Jumlah harus lebih dari 0.</div>';
    } elseif($jml > 0) {
        $koneksi->begin_transaction();
        try {
            $stmt = $koneksi->prepare("INSERT INTO barang_masuk(no_penerimaan,id_barang,id_supplier,jumlah,no_surat_jalan,dokumen,tanggal_masuk,keterangan,id_user) VALUES(?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("siiissssi",$no,$id_b,$id_s,$jml,$sj,$dok,$tgl,$ket,$_SESSION['id_user']);
            $stmt->execute();
            $koneksi->query("UPDATE barang SET stok=stok+$jml WHERE id_barang=$id_b");

            // Jika berasal dari pengajuan, tandai otomatis jadi selesai
            $id_pjn = (int)($_POST['id_pengajuan']??0);
            if($id_pjn > 0){
                $koneksi->query("UPDATE pengajuan_barang SET status='selesai' WHERE id_pengajuan=$id_pjn AND status='disetujui'");
            }

            $koneksi->commit();
            $data_tersimpan = $koneksi->query("SELECT bm.*,b.nama_barang,b.kode_barang,b.satuan,b.stok as stok_kini,COALESCE(s.nama_supplier,'—') as nama_supplier FROM barang_masuk bm JOIN barang b ON bm.id_barang=b.id_barang LEFT JOIN supplier s ON bm.id_supplier=s.id_supplier WHERE bm.no_penerimaan='$no'")->fetch_assoc();
            $pesan = '<div class="alert alert-success">✅ Barang masuk berhasil dicatat. No: <strong>'.$no.'</strong>'
                   . ($id_pjn > 0 ? ' — Pengajuan otomatis ditandai <strong>Selesai</strong>.' : '')
                   . '</div>';
        } catch(Exception $e){
            $koneksi->rollback();
            $pesan = '<div class="alert alert-danger">❌ Gagal: '.$e->getMessage().'</div>';
        }
    }
}

$no_baru   = generateKodeMasuk($koneksi);
$barang    = $koneksi->query("SELECT id_barang,kode_barang,nama_barang,satuan,ukuran,stok FROM barang ORDER BY nama_barang");
$suppliers = $koneksi->query("SELECT id_supplier,kode_supplier,nama_supplier FROM supplier ORDER BY nama_supplier");

// Pengajuan yang sudah disetujui milik staf ini — untuk fitur pre-fill
$pengajuan_acc = $koneksi->query(
    "SELECT pj.id_pengajuan, pj.no_pengajuan, pj.jumlah, pj.alasan,
            pj.tgl_pengajuan, b.id_barang, b.nama_barang, b.kode_barang,
            b.satuan, b.ukuran, b.stok
     FROM pengajuan_barang pj
     JOIN barang b ON pj.id_barang=b.id_barang
     WHERE pj.status='disetujui' AND pj.id_staf={$_SESSION['id_user']}
     ORDER BY pj.tgl_pengajuan DESC"
);

// Riwayat dengan pagination
$search   = sanitize($_GET['search']??'');
$pg_r     = max(1,(int)($_GET['p']??1));
$per_r    = 10;
$where    = $search ? "WHERE b.nama_barang LIKE '%$search%' OR bm.no_penerimaan LIKE '%$search%'" : "";
$total_r  = $koneksi->query("SELECT COUNT(*) c FROM barang_masuk bm JOIN barang b ON bm.id_barang=b.id_barang $where")->fetch_assoc()['c'];
$total_pr = max(1,ceil($total_r/$per_r));
$pg_r     = min($pg_r,$total_pr);
$off_r    = ($pg_r-1)*$per_r;
$riwayat  = $koneksi->query("SELECT bm.*,b.nama_barang,b.satuan,s.nama_supplier,u.nama_lengkap FROM barang_masuk bm JOIN barang b ON bm.id_barang=b.id_barang LEFT JOIN supplier s ON bm.id_supplier=s.id_supplier JOIN users u ON bm.id_user=u.id_user $where ORDER BY bm.created_at DESC LIMIT $per_r OFFSET $off_r");

include 'includes/header.php';
?>
<?= $pesan ?>

<?php if($data_tersimpan): ?>
<!-- KONFIRMASI DATA TERSIMPAN -->
<div class="card" style="border:2px solid var(--green-mid);">
  <div class="card-head" style="background:var(--green-lt);">
    <h3 style="color:var(--green-mid);">✅ Data Barang Masuk Berhasil Disimpan</h3>
    <span style="color:var(--green-mid);">Ringkasan penerimaan</span>
  </div>
  <div class="card-body">
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:16px;">
      <div style="background:var(--table-head);border-radius:6px;padding:14px;">
        <div style="font-size:10px;text-transform:uppercase;letter-spacing:0.5px;color:var(--muted);font-weight:600;margin-bottom:4px;">No. Penerimaan</div>
        <div style="font-size:15px;font-weight:700;color:var(--text);"><?= sanitize($data_tersimpan['no_penerimaan']) ?></div>
      </div>
      <div style="background:var(--table-head);border-radius:6px;padding:14px;">
        <div style="font-size:10px;text-transform:uppercase;letter-spacing:0.5px;color:var(--muted);font-weight:600;margin-bottom:4px;">Tanggal Masuk</div>
        <div style="font-size:15px;font-weight:700;color:var(--text);"><?= date('d/m/Y',strtotime($data_tersimpan['tanggal_masuk'])) ?></div>
      </div>
      <div style="background:var(--table-head);border-radius:6px;padding:14px;">
        <div style="font-size:10px;text-transform:uppercase;letter-spacing:0.5px;color:var(--muted);font-weight:600;margin-bottom:4px;">Supplier</div>
        <div style="font-size:15px;font-weight:700;color:var(--text);"><?= sanitize($data_tersimpan['nama_supplier']) ?></div>
      </div>
    </div>
    <table style="margin-top:8px;">
      <thead>
        <tr><th>Kode Barang</th><th>Nama Barang</th><th>Jumlah Diterima</th><th>Satuan</th><th>Stok Sekarang</th><th>No. Surat Jalan</th></tr>
      </thead>
      <tbody>
        <tr>
          <td><span class="code-badge"><?= sanitize($data_tersimpan['kode_barang']) ?></span></td>
          <td><strong><?= sanitize($data_tersimpan['nama_barang']) ?></strong></td>
          <td><strong style="font-size:16px;color:var(--green-mid);">+<?= $data_tersimpan['jumlah'] ?></strong></td>
          <td><?= sanitize($data_tersimpan['satuan']) ?></td>
          <td><strong><?= $data_tersimpan['stok_kini'] ?></strong> <?= sanitize($data_tersimpan['satuan']) ?></td>
          <td><?= sanitize($data_tersimpan['no_surat_jalan']??'—') ?></td>
        </tr>
      </tbody>
    </table>
    <?php if($data_tersimpan['dokumen']): ?>
    <div style="margin-top:12px;font-size:13px;color:var(--muted);">
      📎 Dokumen: <a href="uploads/dokumen/<?= $data_tersimpan['dokumen'] ?>" target="_blank" style="color:var(--primary);font-weight:600;"><?= $data_tersimpan['dokumen'] ?></a>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- FORM BARANG MASUK -->
<div class="card">
  <div class="card-head" style="background:var(--green-lt);">
    <h3 style="color:var(--green-mid);">📥 Form Penerimaan Barang</h3>
    <span style="color:var(--green-mid);font-size:12px;">Hanya dapat diinput setelah pengajuan disetujui Kepala Gudang</span>
  </div>
  <div class="card-body">

    <?php
    $jml_acc = $pengajuan_acc ? $pengajuan_acc->num_rows : 0;
    if($jml_acc > 0): ?>
    <!-- Tombol Isi dari Pengajuan -->
    <div class="alert alert-info" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
      <div>
        📋 Kamu memiliki <strong><?= $jml_acc ?></strong> pengajuan yang sudah disetujui dan belum dieksekusi.
      </div>
      <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modal-pilih-pengajuan')">
        📋 Isi dari Pengajuan
      </button>
    </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="form-masuk">
      <input type="hidden" name="id_pengajuan" id="hidden-id-pjn" value="0">
      <div id="badge-dari-pjn" style="display:none;" class="alert alert-success" style="font-size:12px;">
        ✅ Form diisi dari pengajuan: <strong id="badge-no-pjn"></strong> — kamu masih bisa mengubah data sebelum simpan.
        <button type="button" onclick="resetPengajuan()" style="background:none;border:none;cursor:pointer;color:var(--red-mid);margin-left:8px;font-weight:700;">✕ Reset Manual</button>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label>No. Penerimaan (otomatis)</label>
          <input type="text" value="<?= $no_baru ?>" readonly>
        </div>
        <div class="form-group">
          <label>Tanggal Masuk</label>
          <input type="date" name="tanggal_masuk" value="<?= date('Y-m-d') ?>" required>
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label>Pilih Barang</label>
          <select name="id_barang" id="sel-barang" required onchange="updateSatuan(this)">
            <option value="">-- Pilih Barang --</option>
            <?php while($b=$barang->fetch_assoc()): ?>
            <option value="<?= $b['id_barang'] ?>" data-satuan="<?= sanitize($b['satuan']) ?>" data-stok="<?= $b['stok'] ?>">
              <?= sanitize($b['kode_barang']) ?> — <?= sanitize($b['nama_barang']) ?> <?= $b['ukuran'] ?> (Stok: <?= $b['stok'] ?>)
            </option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Jumlah Diterima</label>
          <div style="display:flex;gap:8px;align-items:center;">
            <input type="number" name="jumlah" id="inp-jumlah" min="1" placeholder="0" required style="flex:1;">
            <span id="sat-label" style="font-weight:600;color:var(--muted);min-width:50px;font-size:13px;">—</span>
          </div>
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label>Supplier</label>
          <select name="id_supplier">
            <option value="">-- Pilih Supplier --</option>
            <?php while($s=$suppliers->fetch_assoc()): ?>
            <option value="<?= $s['id_supplier'] ?>"><?= sanitize($s['kode_supplier']) ?> — <?= sanitize($s['nama_supplier']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label>No. Surat Jalan</label>
          <input type="text" name="no_surat_jalan" placeholder="Nomor DO / Surat Jalan">
        </div>
      </div>
      <div class="form-group">
        <label>Upload Dokumen Supplier (PDF/JPG/PNG, maks 5MB)</label>
        <input type="file" name="dokumen" accept=".pdf,.jpg,.jpeg,.png" style="padding:6px;">
        <div style="font-size:11px;color:var(--muted);margin-top:4px;">Opsional — sebagai bukti cross-check surat jalan dari supplier</div>
      </div>
      <div class="form-group">
        <label>Keterangan</label>
        <textarea name="keterangan" id="inp-keterangan" placeholder="Catatan tambahan (opsional)"></textarea>
      </div>
      <div class="form-actions">
        <button type="reset" class="btn btn-outline">🔄 Reset</button>
        <button type="submit" class="btn btn-success">✔ Simpan Penerimaan</button>
      </div>
    </form>
  </div>
</div>

<div class="toolbar">
  <h3 style="font-size:14px;font-weight:700;">Riwayat Barang Masuk</h3>
  <form method="GET" style="display:flex;gap:8px;">
    <div class="search-box"><span>🔍</span><input type="text" name="search" placeholder="Cari..." value="<?= $search ?>"></div>
    <button class="btn btn-outline">Cari</button>
    <?php if($search): ?><a href="barang_masuk.php" class="btn btn-outline">✕</a><?php endif; ?>
  </form>
</div>

<div class="card">
  <div class="card-head">
    <h3>📋 Riwayat Penerimaan Barang</h3>
    <span>Total: <?=$total_r?> data — Halaman <?=$pg_r?>/<?=$total_pr?></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>No. Penerimaan</th><th>Tanggal</th><th>Barang</th><th>Jumlah</th><th>Supplier</th><th>No. SJ</th><th>Dokumen</th><th>Dicatat Oleh</th></tr>
      </thead>
      <tbody>
        <?php if($riwayat->num_rows===0): ?>
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:24px;">Belum ada data.</td></tr>
        <?php endif; ?>
        <?php while($r=$riwayat->fetch_assoc()): ?>
        <tr>
          <td><span class="badge badge-in"><?= sanitize($r['no_penerimaan']) ?></span></td>
          <td><?= date('d/m/Y',strtotime($r['tanggal_masuk'])) ?></td>
          <td><?= sanitize($r['nama_barang']) ?></td>
          <td><strong><?= $r['jumlah'] ?></strong> <?= sanitize($r['satuan']) ?></td>
          <td><?= $r['nama_supplier'] ? sanitize($r['nama_supplier']) : '<span style="color:var(--muted)">—</span>' ?></td>
          <td><?= $r['no_surat_jalan'] ? sanitize($r['no_surat_jalan']) : '—' ?></td>
          <td>
            <?php if($r['dokumen']): ?>
            <a href="uploads/dokumen/<?= $r['dokumen'] ?>" target="_blank" class="btn btn-outline btn-xs">📎 Lihat</a>
            <?php else: ?>
            <span style="color:var(--muted);font-size:12px;">—</span>
            <?php endif; ?>
          </td>
          <td style="font-size:12px;color:var(--muted);"><?= sanitize($r['nama_lengkap']) ?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <?php if($total_pr > 1): ?>
  <div class="pagination no-print">
    <?php $qs=http_build_query(['search'=>$search]); ?>
    <?php if($pg_r>1): ?>
    <a class="page-btn" href="?<?=$qs?>&p=1">«</a>
    <a class="page-btn" href="?<?=$qs?>&p=<?=$pg_r-1?>">‹ Prev</a>
    <?php endif; ?>
    <?php for($i=max(1,$pg_r-2);$i<=min($total_pr,$pg_r+2);$i++): ?>
    <a class="page-btn <?=$i==$pg_r?'active':''?>" href="?<?=$qs?>&p=<?=$i?>"><?=$i?></a>
    <?php endfor; ?>
    <?php if($pg_r<$total_pr): ?>
    <a class="page-btn" href="?<?=$qs?>&p=<?=$pg_r+1?>">Next ›</a>
    <a class="page-btn" href="?<?=$qs?>&p=<?=$total_pr?>">»</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<?php if($jml_acc > 0): ?>
<!-- MODAL PILIH PENGAJUAN -->
<div class="modal-overlay" id="modal-pilih-pengajuan">
  <div class="modal" style="width:640px;">
    <div class="modal-head">
      <h3>📋 Pilih Pengajuan yang Sudah Disetujui</h3>
      <button class="modal-close" onclick="closeModal('modal-pilih-pengajuan')">✕</button>
    </div>
    <div class="modal-body" style="padding:0;">
      <table style="width:100%;border-collapse:collapse;">
        <thead>
          <tr>
            <th style="padding:10px 14px;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted);background:var(--table-head);border-bottom:2px solid var(--border);">No. Pengajuan</th>
            <th style="padding:10px 14px;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted);background:var(--table-head);border-bottom:2px solid var(--border);">Barang</th>
            <th style="padding:10px 14px;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted);background:var(--table-head);border-bottom:2px solid var(--border);">Jumlah</th>
            <th style="padding:10px 14px;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted);background:var(--table-head);border-bottom:2px solid var(--border);">Tanggal</th>
            <th style="padding:10px 14px;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted);background:var(--table-head);border-bottom:2px solid var(--border);">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php $pengajuan_acc->data_seek(0); while($pj=$pengajuan_acc->fetch_assoc()): ?>
          <tr style="border-bottom:1px solid var(--border);">
            <td style="padding:11px 14px;font-size:12px;">
              <span class="code-badge"><?= sanitize($pj['no_pengajuan']) ?></span>
            </td>
            <td style="padding:11px 14px;">
              <div style="font-weight:600;font-size:13px;"><?= sanitize($pj['nama_barang']) ?></div>
              <div style="font-size:11px;color:var(--muted);"><?= sanitize($pj['kode_barang']) ?> <?= sanitize($pj['ukuran']??'') ?></div>
            </td>
            <td style="padding:11px 14px;font-weight:700;font-size:14px;">
              <?= $pj['jumlah'] ?> <span style="font-size:11px;font-weight:400;color:var(--muted);"><?= sanitize($pj['satuan']) ?></span>
            </td>
            <td style="padding:11px 14px;font-size:12px;color:var(--muted);">
              <?= date('d/m/Y', strtotime($pj['tgl_pengajuan'])) ?>
            </td>
            <td style="padding:11px 14px;">
              <button type="button" class="btn btn-primary btn-xs"
                onclick='pilihPengajuan(<?= htmlspecialchars(json_encode([
                  "id_pengajuan" => $pj["id_pengajuan"],
                  "no_pengajuan" => $pj["no_pengajuan"],
                  "id_barang"    => $pj["id_barang"],
                  "jumlah"       => $pj["jumlah"],
                  "alasan"       => $pj["alasan"]??""
                ])) ?>)'>
                ✔ Pilih
              </button>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn btn-outline" onclick="closeModal('modal-pilih-pengajuan')">Tutup</button>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
function updateSatuan(s){
  const o=s.options[s.selectedIndex];
  document.getElementById('sat-label').textContent=o.dataset.satuan||'—';
}

function pilihPengajuan(d){
  // Set hidden field
  document.getElementById('hidden-id-pjn').value = d.id_pengajuan;

  // Pre-fill barang
  const sel = document.getElementById('sel-barang');
  for(let o of sel.options){
    if(parseInt(o.value) === parseInt(d.id_barang)){
      o.selected = true;
      // Trigger satuan label
      document.getElementById('sat-label').textContent = o.dataset.satuan||'—';
      break;
    }
  }

  // Pre-fill jumlah
  document.getElementById('inp-jumlah').value = d.jumlah;

  // Pre-fill keterangan
  document.getElementById('inp-keterangan').value = d.alasan || '';

  // Tampilkan badge
  document.getElementById('badge-dari-pjn').style.display = 'flex';
  document.getElementById('badge-no-pjn').textContent = d.no_pengajuan;

  closeModal('modal-pilih-pengajuan');
}

function resetPengajuan(){
  document.getElementById('hidden-id-pjn').value = '0';
  document.getElementById('badge-dari-pjn').style.display = 'none';
  document.getElementById('badge-no-pjn').textContent = '';
  document.getElementById('sel-barang').selectedIndex = 0;
  document.getElementById('inp-jumlah').value = '';
  document.getElementById('inp-keterangan').value = '';
  document.getElementById('sat-label').textContent = '—';
}
</script>
<?php include 'includes/footer.php'; ?>
