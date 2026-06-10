<?php
session_start();
require_once 'includes/koneksi.php';
requireLogin();
requireAdminOrKepala();
$page_title="Approval Pengajuan"; $page_desc="Persetujuan pengajuan barang dari Staf Gudang";

$pesan='';

// ACC
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='acc'){
    $id  = (int)$_POST['id_pengajuan'];
    $cat = sanitize($_POST['catatan_kepala']??'');
    $tgl = date('Y-m-d');
    $stmt= $koneksi->prepare("UPDATE pengajuan_barang SET status='disetujui',catatan_kepala=?,id_kepala=?,tgl_keputusan=? WHERE id_pengajuan=?");
    $stmt->bind_param("sisi",$cat,$_SESSION['id_user'],$tgl,$id);
    $pesan=$stmt->execute()
        ?'<div class="alert alert-success">✅ Pengajuan berhasil disetujui. Admin dapat segera memproses penerimaan barang.</div>'
        :'<div class="alert alert-danger">❌ Gagal menyetujui pengajuan.</div>';
}

// TOLAK
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='tolak'){
    $id  = (int)$_POST['id_pengajuan'];
    $cat = sanitize($_POST['catatan_kepala']??'');
    $tgl = date('Y-m-d');
    $stmt= $koneksi->prepare("UPDATE pengajuan_barang SET status='ditolak',catatan_kepala=?,id_kepala=?,tgl_keputusan=? WHERE id_pengajuan=?");
    $stmt->bind_param("sisi",$cat,$_SESSION['id_user'],$tgl,$id);
    $pesan=$stmt->execute()
        ?'<div class="alert alert-warning">⚠️ Pengajuan ditolak. Staf Gudang akan mendapat notifikasi.</div>'
        :'<div class="alert alert-danger">❌ Gagal menolak pengajuan.</div>';
}

// SELESAI — Kepala Gudang atau Admin tandai selesai setelah Staf eksekusi
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='selesai' && isAdminOrKepala()){
    $id  = (int)$_POST['id_pengajuan'];
    $koneksi->query("UPDATE pengajuan_barang SET status='selesai' WHERE id_pengajuan=$id");
    $pesan='<div class="alert alert-success">✅ Pengajuan ditandai selesai.</div>';
}

$filter   = sanitize($_GET['status']??'semua');
$per_page = 10;
$page_num = max(1,(int)($_GET['p']??1));
$where    = $filter!=='semua' ? "WHERE pj.status='$filter'" : "";

$total_q  = $koneksi->query("SELECT COUNT(*) c FROM pengajuan_barang pj $where")->fetch_assoc()['c'];
$total_pg = max(1,ceil($total_q/$per_page));
$page_num = min($page_num,$total_pg);
$offset   = ($page_num-1)*$per_page;

$list = $koneksi->query("SELECT pj.*,b.nama_barang,b.kode_barang,b.satuan,b.stok,b.stok_minimum,
    us.nama_lengkap as nama_staf, uk.nama_lengkap as nama_kepala
    FROM pengajuan_barang pj
    JOIN barang b ON pj.id_barang=b.id_barang
    JOIN users us ON pj.id_staf=us.id_user
    LEFT JOIN users uk ON pj.id_kepala=uk.id_user
    $where ORDER BY
    FIELD(pj.status,'menunggu','disetujui','ditolak','selesai'),
    pj.created_at DESC
    LIMIT $per_page OFFSET $offset");

include 'includes/header.php';
?>
<?= $pesan ?>

<!-- FILTER TAB -->
<div style="display:flex;gap:8px;margin-bottom:18px;flex-wrap:wrap;">
  <?php
  $tabs=[
    'semua'    =>['label'=>'Semua','icon'=>'📋'],
    'menunggu' =>['label'=>'Menunggu','icon'=>'⏳'],
    'disetujui'=>['label'=>'Disetujui','icon'=>'✅'],
    'ditolak'  =>['label'=>'Ditolak','icon'=>'❌'],
    'selesai'  =>['label'=>'Selesai','icon'=>'🏁'],
  ];
  foreach($tabs as $k=>$v):
  ?>
  <a href="?status=<?=$k?>" class="btn <?=$filter===$k?'btn-primary':'btn-outline'?>">
    <?=$v['icon']?> <?=$v['label']?>
  </a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-head">
    <h3>✅ Daftar Pengajuan Barang</h3>
    <span>Total: <?=$total_q?> pengajuan — Halaman <?=$page_num?>/<?=$total_pg?></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>No. Pengajuan</th><th>Tanggal</th><th>Staf</th>
          <th>Barang</th><th>Jumlah</th><th>Stok Kini</th>
          <th>Status</th><th>Catatan</th><th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if($list->num_rows===0): ?>
        <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:28px;">Tidak ada pengajuan.</td></tr>
        <?php endif; ?>
        <?php while($r=$list->fetch_assoc()): $s=getStatusStok($r['stok'],$r['stok_minimum']); ?>
        <tr>
          <td><span class="code-badge"><?=sanitize($r['no_pengajuan'])?></span></td>
          <td><?=date('d/m/Y',strtotime($r['tgl_pengajuan']))?></td>
          <td>
            <div style="font-weight:600;font-size:13px;"><?=sanitize($r['nama_staf'])?></div>
            <div style="font-size:11px;color:var(--muted);">Staf Gudang</div>
          </td>
          <td>
            <div style="font-weight:600;"><?=sanitize($r['nama_barang'])?></div>
            <div style="font-size:11px;color:var(--muted);"><?=sanitize($r['kode_barang'])?></div>
          </td>
          <td><strong><?=$r['jumlah']?></strong> <?=sanitize($r['satuan'])?></td>
          <td>
            <strong style="color:<?=$s['color']?>"><?=$r['stok']?></strong>
            <span class="badge <?=$s['class']?>" style="display:block;margin-top:3px;"><?=$s['label']?></span>
          </td>
          <td>
            <?php
            $badge=match($r['status']){
              'menunggu'  =>'badge-menunggu',
              'disetujui' =>'badge-disetujui',
              'ditolak'   =>'badge-ditolak',
              'selesai'   =>'badge-selesai',
              default     =>'badge-menunggu'
            };
            $label=match($r['status']){
              'menunggu'  =>'⏳ Menunggu',
              'disetujui' =>'✅ Disetujui',
              'ditolak'   =>'❌ Ditolak',
              'selesai'   =>'🏁 Selesai',
              default     =>$r['status']
            };
            ?>
            <span class="badge <?=$badge?>"><?=$label?></span>
            <?php if($r['tgl_keputusan']): ?>
            <div style="font-size:11px;color:var(--muted);margin-top:2px;"><?=date('d/m/Y',strtotime($r['tgl_keputusan']))?></div>
            <?php endif; ?>
          </td>
          <td style="font-size:12px;color:var(--muted);max-width:160px;">
            <?php if($r['alasan']): ?>
            <div style="margin-bottom:4px;"><strong>Alasan:</strong> <?=sanitize($r['alasan'])?></div>
            <?php endif; ?>
            <?php if($r['catatan_kepala']): ?>
            <div><strong>Catatan:</strong> <?=sanitize($r['catatan_kepala'])?></div>
            <?php endif; ?>
          </td>
          <td>
            <?php if($r['status']==='menunggu' && (isKepala()||isAdmin())): ?>
            <div style="display:flex;flex-direction:column;gap:5px;">
              <button class="btn btn-success btn-xs"
                onclick="prosesAcc(<?=$r['id_pengajuan']?>, '<?=sanitize($r['nama_barang'])?>', <?=$r['jumlah']?>, '<?=sanitize($r['satuan'])?>')">
                ✅ Setujui
              </button>
              <button class="btn btn-danger-soft btn-xs"
                onclick="prosesTolak(<?=$r['id_pengajuan']?>, '<?=sanitize($r['nama_barang'])?>')">
                ❌ Tolak
              </button>
            </div>
            <?php elseif($r['status']==='disetujui' && isStaf()): ?>
            <div style="display:flex;flex-direction:column;gap:5px;">
              <a href="barang_masuk.php" class="btn btn-primary btn-xs">📥 Input Masuk</a>
            </div>
            <?php elseif($r['status']==='disetujui' && isAdminOrKepala()): ?>
            <div style="display:flex;flex-direction:column;gap:5px;">
              <form method="POST" style="margin:0;">
                <input type="hidden" name="aksi" value="selesai">
                <input type="hidden" name="id_pengajuan" value="<?=$r['id_pengajuan']?>">
                <button type="submit" class="btn btn-outline btn-xs" style="width:100%;"
                  onclick="return confirm('Tandai pengajuan ini selesai?')">🏁 Tandai Selesai</button>
              </form>
            </div>
            <?php else: ?>
            <span style="color:var(--muted);font-size:12px;">—</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <?php if($total_pg > 1): ?>
  <div class="pagination no-print">
    <?php $qs=http_build_query(['status'=>$filter]); ?>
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

<!-- MODAL ACC -->
<div class="modal-overlay" id="modal-acc">
  <div class="modal">
    <div class="modal-head">
      <h3>✅ Setujui Pengajuan</h3>
      <button class="modal-close" onclick="closeModal('modal-acc')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="aksi" value="acc">
      <input type="hidden" name="id_pengajuan" id="acc-id">
      <div class="modal-body">
        <div id="acc-info" style="background:var(--green-lt);border-radius:6px;padding:12px 14px;margin-bottom:16px;font-size:13px;color:var(--green-mid);"></div>
        <div class="form-group">
          <label>Catatan untuk Staf (opsional)</label>
          <textarea name="catatan_kepala" placeholder="Misal: Segera diproses, prioritas tinggi..."></textarea>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-acc')">Batal</button>
        <button type="submit" class="btn btn-success">✅ Konfirmasi Setujui</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL TOLAK -->
<div class="modal-overlay" id="modal-tolak">
  <div class="modal">
    <div class="modal-head">
      <h3>❌ Tolak Pengajuan</h3>
      <button class="modal-close" onclick="closeModal('modal-tolak')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="aksi" value="tolak">
      <input type="hidden" name="id_pengajuan" id="tolak-id">
      <div class="modal-body">
        <div id="tolak-info" style="background:var(--red-lt);border-radius:6px;padding:12px 14px;margin-bottom:16px;font-size:13px;color:var(--red-mid);"></div>
        <div class="form-group">
          <label>Alasan Penolakan <span style="color:var(--red)">*</span></label>
          <textarea name="catatan_kepala" placeholder="Jelaskan alasan penolakan..." required style="min-height:80px;"></textarea>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-tolak')">Batal</button>
        <button type="submit" class="btn btn-danger-soft">❌ Konfirmasi Tolak</button>
      </div>
    </form>
  </div>
</div>

<script>
function prosesAcc(id, nama, jml, sat){
  document.getElementById('acc-id').value = id;
  document.getElementById('acc-info').innerHTML =
    `Anda akan menyetujui pengajuan: <strong>${nama}</strong> sebanyak <strong>${jml} ${sat}</strong>.<br>
     Setelah disetujui, Admin akan memproses penerimaan barang.`;
  openModal('modal-acc');
}
function prosesTolak(id, nama){
  document.getElementById('tolak-id').value = id;
  document.getElementById('tolak-info').innerHTML =
    `Anda akan menolak pengajuan: <strong>${nama}</strong>.`;
  openModal('modal-tolak');
}
</script>
<?php include 'includes/footer.php'; ?>
