<?php
$current = basename($_SERVER['PHP_SELF']);
// Dark mode dari session
$dark = isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'];
// Handle toggle
if(isset($_GET['toggle_dark'])){
    $_SESSION['dark_mode'] = !$dark;
    redirect(strtok($_SERVER['REQUEST_URI'],'?'));
}
$notif_kepala = (isKepala() || isAdmin()) ? countPengajuanMenunggu($koneksi) : 0;
$notif_staf   = isStaf() ? countPengajuanStaf($koneksi, $_SESSION['id_user']) : 0;
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?= $dark ? 'dark' : 'light' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($page_title) ? $page_title.' — ' : '' ?>Inventory GST52</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
<style>
/* ══ LIGHT & DARK THEME VARIABLES ══ */
:root {
  --primary:#1565C0; --primary-dk:#0D47A1; --primary-lt:#E3F2FD;
  --accent:#F5C518;  --accent-dk:#c9a010;
  --green:#1B5E20;   --green-lt:#E8F5E9;   --green-mid:#2e7d32;
  --orange:#BF360C;  --orange-lt:#FBE9E7;
  --red:#B71C1C;     --red-lt:#FFEBEE;     --red-mid:#C62828;
  --sidebar-w:240px; --topbar-h:60px;
  --radius:8px;
  --shadow-sm:0 1px 4px rgba(0,0,0,0.10);
  --shadow-md:0 4px 14px rgba(0,0,0,0.13);
}
[data-theme="light"] {
  --bg:          #F0F2F5;
  --white:       #FFFFFF;
  --sidebar-bg:  #1A237E;
  --sidebar-txt: rgba(255,255,255,0.80);
  --sidebar-act: rgba(255,255,255,0.15);
  --topbar-bg:   #FFFFFF;
  --card-bg:     #FFFFFF;
  --border:      #DDE2EA;
  --text:        #111827;
  --text-sub:    #374151;
  --muted:       #6B7280;
  --input-bg:    #F9FAFB;
  --table-head:  #F3F4F6;
  --hover-row:   #F0F7FF;
}
[data-theme="dark"] {
  --bg:          #0F1117;
  --white:       #1E2130;
  --sidebar-bg:  #090D1A;
  --sidebar-txt: rgba(255,255,255,0.75);
  --sidebar-act: rgba(255,255,255,0.10);
  --topbar-bg:   #161A27;
  --card-bg:     #1E2130;
  --border:      #2A3050;
  --text:        #F1F5F9;
  --text-sub:    #CBD5E1;
  --muted:       #94A3B8;
  --input-bg:    #252B3B;
  --table-head:  #252B3B;
  --hover-row:   #1A2340;
}

/* ══ RESET & BASE ══ */
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh;font-size:14px;transition:background 0.2s,color 0.2s;}
a{color:inherit;text-decoration:none;}

/* ══ SIDEBAR ══ */
.sidebar{width:var(--sidebar-w);min-height:100vh;background:var(--sidebar-bg);display:flex;flex-direction:column;position:fixed;top:0;left:0;bottom:0;z-index:200;}
.sidebar-logo{height:var(--topbar-h);padding:0 18px;display:flex;align-items:center;gap:10px;border-bottom:1px solid rgba(255,255,255,0.08);}
.logo-box{width:36px;height:36px;background:var(--accent);border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;color:#111;text-align:center;line-height:1.15;flex-shrink:0;}
.logo-title{font-size:13px;font-weight:700;color:#fff;line-height:1.2;}
.logo-sub{font-size:10px;color:rgba(255,255,255,0.40);font-weight:400;}
.sidebar-nav{padding:10px 0;flex:1;overflow-y:auto;}
.nav-section{font-size:10px;text-transform:uppercase;letter-spacing:1px;color:rgba(255,255,255,0.30);padding:12px 18px 4px;font-weight:600;}
.nav-item{display:flex;align-items:center;gap:9px;padding:9px 18px;font-size:13px;font-weight:500;color:var(--sidebar-txt);border-left:3px solid transparent;transition:all 0.15s;cursor:pointer;position:relative;}
.nav-item:hover{color:#fff;background:var(--sidebar-act);}
.nav-item.active{color:#fff;background:rgba(255,255,255,0.14);border-left-color:var(--accent);}
.nav-item .ni{font-size:15px;width:18px;text-align:center;flex-shrink:0;}
.nav-badge{background:#ef5350;color:#fff;border-radius:10px;font-size:10px;font-weight:700;padding:1px 6px;margin-left:auto;}
.sidebar-footer{padding:12px 18px;border-top:1px solid rgba(255,255,255,0.07);font-size:11px;color:rgba(255,255,255,0.30);}

/* ══ MAIN ══ */
.main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-height:100vh;}

/* ══ TOPBAR ══ */
.topbar{height:var(--topbar-h);background:var(--topbar-bg);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;padding:0 24px;position:sticky;top:0;z-index:100;box-shadow:var(--shadow-sm);}
.topbar-left h1{font-size:16px;font-weight:700;color:var(--text);}
.topbar-left p{font-size:12px;color:var(--muted);margin-top:1px;}
.topbar-right{display:flex;align-items:center;gap:10px;}
.dark-toggle{background:var(--input-bg);border:1px solid var(--border);border-radius:20px;padding:5px 12px;font-size:12px;font-weight:600;cursor:pointer;color:var(--text);display:flex;align-items:center;gap:6px;transition:all 0.2s;}
.dark-toggle:hover{border-color:var(--primary);}
.user-pill{display:flex;align-items:center;gap:8px;background:var(--input-bg);border-radius:20px;padding:5px 12px 5px 6px;border:1px solid var(--border);}
.user-avatar{width:28px;height:28px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0;}
.user-avatar.ka{background:var(--green-mid);}
.user-avatar.st{background:var(--orange);}
.uname{font-size:13px;font-weight:600;color:var(--text);}
.urole{font-size:10px;color:var(--muted);}

/* ══ CONTENT ══ */
.content{padding:22px;flex:1;}

/* ══ CARDS ══ */
.card{background:var(--card-bg);border-radius:var(--radius);border:1px solid var(--border);box-shadow:var(--shadow-sm);overflow:hidden;margin-bottom:20px;}
.card-head{padding:13px 18px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--border);}
.card-head h3{font-size:14px;font-weight:700;color:var(--text);}
.card-head span{font-size:12px;color:var(--muted);}
.card-body{padding:18px;}

/* ══ TABLES ══ */
.table-wrap{overflow-x:auto;}
table{width:100%;border-collapse:collapse;}
thead th{padding:10px 14px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:var(--muted);background:var(--table-head);border-bottom:2px solid var(--border);white-space:nowrap;}
tbody td{padding:11px 14px;font-size:13px;color:var(--text-sub);border-bottom:1px solid var(--border);vertical-align:middle;}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover td{background:var(--hover-row);}
tfoot td{padding:10px 14px;background:var(--table-head);font-size:13px;font-weight:600;border-top:2px solid var(--accent);}

/* ══ BADGES ══ */
.badge{display:inline-block;padding:3px 9px;border-radius:12px;font-size:11px;font-weight:700;}
.badge-green {background:var(--green-lt); color:var(--green);}
.badge-yellow{background:var(--orange-lt);color:var(--orange);}
.badge-red   {background:var(--red-lt);   color:var(--red);}
.badge-habis {background:#E0E0E0;         color:#424242;}
.badge-in    {background:var(--green-lt); color:var(--green);}
.badge-out   {background:var(--red-lt);   color:var(--red);}
.badge-admin {background:#E8EAF6;         color:#283593;}
.badge-kepala{background:var(--green-lt); color:var(--green);}
.badge-staf  {background:var(--orange-lt);color:var(--orange);}
.badge-menunggu  {background:#FFF8E1;color:#F57F17;}
.badge-disetujui {background:var(--green-lt);color:var(--green);}
.badge-ditolak   {background:var(--red-lt);color:var(--red);}
.badge-selesai   {background:#E8EAF6;color:#283593;}

/* ══ BUTTONS ══ */
.btn{padding:8px 16px;border:none;border-radius:6px;font-family:'Inter',sans-serif;font-size:13px;font-weight:600;cursor:pointer;transition:all 0.15s;display:inline-flex;align-items:center;gap:6px;text-decoration:none;white-space:nowrap;}
.btn-primary  {background:var(--primary);   color:#fff;}
.btn-primary:hover{background:var(--primary-dk);}
.btn-success  {background:var(--green-mid); color:#fff;}
.btn-success:hover{background:var(--green);}
.btn-accent   {background:var(--accent);    color:#111;}
.btn-accent:hover{background:var(--accent-dk);}
.btn-outline  {background:var(--card-bg);   color:var(--text-sub);border:1.5px solid var(--border);}
.btn-outline:hover{background:var(--table-head);}
.btn-danger-soft{background:var(--red-lt);color:var(--red);border:1px solid #FFCDD2;}
.btn-danger-soft:hover{background:var(--red);color:#fff;}
.btn-warning  {background:#FFF8E1;color:#F57F17;border:1px solid #FFE082;}
.btn-warning:hover{background:#F57F17;color:#fff;}
.btn-sm{padding:5px 10px;font-size:12px;}
.btn-xs{padding:3px 8px;font-size:11px;}

/* ══ FORMS ══ */
.form-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.form-grid-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;}
.form-group{margin-bottom:14px;}
.form-group label{display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:var(--muted);margin-bottom:5px;}
.form-group input,.form-group select,.form-group textarea{width:100%;padding:9px 12px;border:1.5px solid var(--border);border-radius:6px;font-family:'Inter',sans-serif;font-size:13px;color:var(--text);background:var(--input-bg);outline:none;transition:border-color 0.15s;}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(21,101,192,0.10);}
.form-group input[readonly]{opacity:0.6;cursor:not-allowed;}
.form-group textarea{resize:vertical;min-height:70px;line-height:1.5;}
.form-actions{display:flex;justify-content:flex-end;gap:10px;padding-top:12px;border-top:1px solid var(--border);margin-top:4px;}

/* ══ TOOLBAR ══ */
.toolbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;gap:12px;flex-wrap:wrap;}
.toolbar-left{display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.search-box{display:flex;align-items:center;gap:8px;background:var(--card-bg);border:1.5px solid var(--border);border-radius:6px;padding:7px 12px;}
.search-box input{border:none;outline:none;font-family:'Inter',sans-serif;font-size:13px;background:transparent;color:var(--text);min-width:200px;}
.search-box:focus-within{border-color:var(--primary);}

/* ══ MODAL ══ */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.55);z-index:999;align-items:center;justify-content:center;backdrop-filter:blur(2px);}
.modal-overlay.show{display:flex;}
.modal{background:var(--card-bg);border-radius:var(--radius);width:540px;max-width:96vw;max-height:92vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,0.30);animation:popIn 0.2s ease;}
@keyframes popIn{from{opacity:0;transform:scale(0.95) translateY(8px)}to{opacity:1;transform:scale(1) translateY(0)}}
.modal-head{padding:15px 20px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--border);position:sticky;top:0;background:var(--card-bg);z-index:1;}
.modal-head h3{font-size:15px;font-weight:700;color:var(--text);}
.modal-close{border:none;background:none;font-size:18px;cursor:pointer;color:var(--muted);padding:2px 6px;border-radius:4px;}
.modal-close:hover{background:var(--table-head);}
.modal-body{padding:20px;}
.modal-foot{padding:13px 20px;background:var(--table-head);border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;}

/* ══ ALERTS ══ */
.alert{padding:11px 16px;border-radius:6px;margin-bottom:16px;font-size:13px;font-weight:500;display:flex;align-items:center;gap:8px;}
.alert-success{background:var(--green-lt);color:var(--green);border-left:4px solid var(--green);}
.alert-danger {background:var(--red-lt);  color:var(--red);  border-left:4px solid var(--red);}
.alert-warning{background:#FFF8E1;color:#E65100;border-left:4px solid #FFA000;}
.alert-info   {background:var(--primary-lt);color:var(--primary);border-left:4px solid var(--primary);}

/* ══ STAT CARDS ══ */
.stat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px;}
.stat-card{background:var(--card-bg);border-radius:var(--radius);padding:18px;border:1px solid var(--border);box-shadow:var(--shadow-sm);display:flex;align-items:center;gap:14px;}
.stat-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;}
.stat-icon.blue  {background:var(--primary-lt);}
.stat-icon.green {background:var(--green-lt);}
.stat-icon.yellow{background:var(--orange-lt);}
.stat-icon.red   {background:var(--red-lt);}
.stat-val{font-size:26px;font-weight:800;line-height:1;color:var(--text);}
.stat-lbl{font-size:12px;color:var(--muted);margin-top:2px;}

/* ══ PROGRESS BAR ══ */
.prog-wrap{display:flex;align-items:center;gap:8px;}
.prog-bar{flex:1;height:7px;background:var(--border);border-radius:4px;overflow:hidden;min-width:80px;}
.prog-fill{height:100%;border-radius:4px;transition:width 0.4s ease;}
.prog-val{font-size:11px;font-weight:700;min-width:32px;text-align:right;}

/* ══ CODE BADGE ══ */
.code-badge{background:var(--table-head);padding:2px 7px;border-radius:4px;font-size:11px;font-family:monospace;color:var(--text-sub);border:1px solid var(--border);}

/* ══ PAGINATION ══ */
.pagination{display:flex;align-items:center;gap:6px;justify-content:center;padding:14px 0 4px;}
.page-btn{padding:6px 12px;border-radius:6px;border:1.5px solid var(--border);background:var(--card-bg);color:var(--text);font-size:13px;font-weight:600;cursor:pointer;transition:all 0.15s;text-decoration:none;display:inline-flex;align-items:center;}
.page-btn:hover{border-color:var(--primary);color:var(--primary);}
.page-btn.active{background:var(--primary);color:#fff;border-color:var(--primary);}
.page-btn:disabled{opacity:0.4;cursor:not-allowed;}

/* ══ PRINT ══ */
@media print{
  .sidebar,.topbar,.toolbar,.btn,.modal-overlay,.no-print,.dark-toggle{display:none!important;}
  .main{margin-left:0!important;}
  .content{padding:0!important;}
  body{background:white;color:black;}
  .card{box-shadow:none;border:1px solid #ccc;}
  table{border-collapse:collapse;}
  td,th{border:1px solid #999!important;padding:6px 10px!important;}
  #print-header{display:block!important;}
}
#print-header{display:none;}
</style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-box">GST<br>52</div>
    <div><div class="logo-title">Global Star</div><div class="logo-sub">Inventory System</div></div>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">Menu Utama</div>
    <a class="nav-item <?= $current==='index.php'?'active':'' ?>" href="index.php">
      <span class="ni">🏠</span> Dashboard
    </a>
    <a class="nav-item <?= $current==='data_barang.php'?'active':'' ?>" href="data_barang.php">
      <span class="ni">📦</span> Data Barang
    </a>

    <?php if(isStaf()): ?>
    <a class="nav-item <?= $current==='barang_masuk.php'?'active':'' ?>" href="barang_masuk.php">
      <span class="ni">📥</span> Barang Masuk
    </a>
    <a class="nav-item <?= $current==='barang_keluar.php'?'active':'' ?>" href="barang_keluar.php">
      <span class="ni">📤</span> Barang Keluar
    </a>
    <a class="nav-item <?= $current==='pengajuan.php'?'active':'' ?>" href="pengajuan.php">
      <span class="ni">📋</span> Pengajuan Barang
      <?php if($notif_staf > 0): ?><span class="nav-badge"><?= $notif_staf ?></span><?php endif; ?>
    </a>
    <?php endif; ?>

    <?php if(isAdminOrKepala()): ?>
    <a class="nav-item <?= $current==='approval.php'?'active':'' ?>" href="approval.php">
      <span class="ni">✅</span> Approval Pengajuan
      <?php if($notif_kepala > 0): ?><span class="nav-badge"><?= $notif_kepala ?></span><?php endif; ?>
    </a>
    <a class="nav-item <?= $current==='transaksi.php'?'active':'' ?>" href="transaksi.php">
      <span class="ni">🔄</span> Riwayat Transaksi
    </a>
    <?php endif; ?>

    <a class="nav-item <?= $current==='stok.php'?'active':'' ?>" href="stok.php">
      <span class="ni">📊</span> Pantau Stok
    </a>
    <a class="nav-item <?= $current==='laporan.php'?'active':'' ?>" href="laporan.php">
      <span class="ni">📋</span> Laporan
    </a>

    <?php if(isAdmin()): ?>
    <div class="nav-section" style="margin-top:8px">Master Data</div>
    <a class="nav-item <?= $current==='kategori.php'?'active':'' ?>" href="kategori.php">
      <span class="ni">🏷️</span> Kategori Barang
    </a>
    <a class="nav-item <?= $current==='supplier.php'?'active':'' ?>" href="supplier.php">
      <span class="ni">🏭</span> Supplier
    </a>
    <a class="nav-item <?= $current==='users.php'?'active':'' ?>" href="users.php">
      <span class="ni">👥</span> Pengguna
    </a>
    <?php endif; ?>

    <div class="nav-section" style="margin-top:8px">Akun</div>
    <a class="nav-item" href="logout.php"><span class="ni">🚪</span> Keluar</a>
  </nav>
  <div class="sidebar-footer"><?= APP_VER ?> &bull; Localhost &copy; 2026</div>
</aside>

<!-- MAIN -->
<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <h1><?= $page_title ?? 'Dashboard' ?></h1>
      <?php if(isset($page_desc)): ?><p><?= $page_desc ?></p><?php endif; ?>
    </div>
    <div class="topbar-right">
      <!-- Dark/Light Toggle -->
      <a href="?toggle_dark=1" class="dark-toggle no-print">
        <?= $dark ? '☀️ Mode Terang' : '🌙 Mode Gelap' ?>
      </a>
      <?php
        $av_class = isAdmin() ? '' : (isKepala() ? 'ka' : 'st');
        $initial  = strtoupper(mb_substr($_SESSION['nama_lengkap'],0,1));
      ?>
      <div class="user-pill">
        <div class="user-avatar <?= $av_class ?>"><?= $initial ?></div>
        <div>
          <div class="uname"><?= sanitize($_SESSION['nama_lengkap']) ?></div>
          <div class="urole"><?= getRoleLabel($_SESSION['role']) ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="content">
