<?php
// sidebar.php — included in every admin page
// Uses exact DB columns: donors.status, hospitals.status, organ_requests.status
$current = basename($_SERVER['PHP_SELF']);
function isActive($page, $current) { return $page === $current ? 'active' : ''; }

// Pending counts using real tables
$pd = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM donors   WHERE status='Pending'"))['c'];
$ph = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM hospitals WHERE status='Pending'"))['c'];
$pr = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM organ_requests WHERE status='Pending'"))['c'];
$pb = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM brain_death_cases WHERE status='Pending'"))['c'];
?>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{
  --crimson:#C0392B;--crimson-dark:#922B21;--crimson-light:#E74C3C;
  --sidebar-bg:#111113;--sidebar-border:rgba(255,255,255,0.07);
  --text-primary:#F5F5F7;--text-muted:#8E8E93;
  --accent:#FF453A;--green:#30D158;--orange:#FF9F0A;--blue:#0A84FF;
  --surface:#1C1C1E;--surface2:#2C2C2E;--white:#fff;
}
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'DM Sans',sans-serif;background:#0D0D0F;color:var(--text-primary);display:flex;min-height:100vh;}

/* SIDEBAR */
.sidebar{width:260px;min-height:100vh;background:var(--sidebar-bg);border-right:1px solid var(--sidebar-border);display:flex;flex-direction:column;position:fixed;top:0;left:0;z-index:100;overflow-y:auto;}
.sidebar-brand{padding:28px 24px 20px;border-bottom:1px solid var(--sidebar-border);}
.sidebar-brand .brand-icon{width:44px;height:44px;background:linear-gradient(135deg,var(--crimson),var(--crimson-light));border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;color:white;margin-bottom:12px;box-shadow:0 4px 16px rgba(192,57,43,0.4);}
.sidebar-brand h2{font-family:'Playfair Display',serif;font-size:17px;color:var(--white);line-height:1.3;}
.sidebar-brand span{font-size:11px;color:var(--text-muted);letter-spacing:1.5px;text-transform:uppercase;}
.nav-section{padding:16px 16px 0;}
.nav-label{font-size:10px;font-weight:600;color:var(--text-muted);letter-spacing:2px;text-transform:uppercase;padding:0 8px;margin-bottom:6px;}
.nav-link{display:flex;align-items:center;gap:12px;padding:11px 12px;border-radius:10px;color:var(--text-muted);text-decoration:none;font-size:14px;font-weight:500;transition:all .18s;margin-bottom:2px;}
.nav-link i{width:18px;font-size:15px;text-align:center;}
.nav-link:hover{background:rgba(255,255,255,0.05);color:var(--white);}
.nav-link.active{background:rgba(192,57,43,0.18);color:var(--crimson-light);border:1px solid rgba(192,57,43,0.3);}
.nav-link .nbadge{margin-left:auto;background:var(--crimson);color:white;border-radius:20px;font-size:10px;padding:2px 7px;font-weight:700;}
.sidebar-footer{margin-top:auto;padding:16px;border-top:1px solid var(--sidebar-border);}
.admin-info{display:flex;align-items:center;gap:10px;padding:10px;border-radius:10px;background:rgba(255,255,255,0.04);margin-bottom:10px;}
.admin-avatar{width:36px;height:36px;background:linear-gradient(135deg,var(--crimson),var(--crimson-light));border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;color:white;flex-shrink:0;}
.admin-info-text p{font-size:13px;font-weight:600;color:var(--white);}
.admin-info-text span{font-size:11px;color:var(--text-muted);}
.logout-btn{display:flex;align-items:center;gap:8px;width:100%;padding:10px 12px;background:rgba(255,69,58,0.12);border:1px solid rgba(255,69,58,0.25);border-radius:10px;color:var(--accent);font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;transition:all .18s;font-family:'DM Sans',sans-serif;}
.logout-btn:hover{background:rgba(255,69,58,0.22);}

/* MAIN */
.main-content{margin-left:260px;flex:1;min-height:100vh;display:flex;flex-direction:column;}
.topbar{background:rgba(17,17,19,0.9);backdrop-filter:blur(12px);border-bottom:1px solid var(--sidebar-border);padding:16px 32px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:90;}
.topbar-title h1{font-family:'Playfair Display',serif;font-size:22px;color:var(--white);}
.topbar-title p{font-size:13px;color:var(--text-muted);margin-top:1px;}
.topbar-actions{display:flex;gap:10px;align-items:center;}
.topbar-badge{background:rgba(255,159,10,0.15);border:1px solid rgba(255,159,10,0.3);color:var(--orange);border-radius:8px;padding:6px 12px;font-size:12px;font-weight:600;}
.page-body{padding:28px 32px;flex:1;}

/* STAT CARDS */
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:28px;}
.stat-card{background:var(--surface);border:1px solid rgba(255,255,255,0.06);border-radius:16px;padding:22px;position:relative;overflow:hidden;transition:transform .2s,box-shadow .2s;}
.stat-card:hover{transform:translateY(-2px);box-shadow:0 12px 32px rgba(0,0,0,0.3);}
.stat-card::before{content:'';position:absolute;top:0;right:0;width:80px;height:80px;border-radius:0 16px 0 100%;opacity:.08;}
.stat-card.red::before{background:var(--crimson-light);}
.stat-card.green::before{background:var(--green);}
.stat-card.orange::before{background:var(--orange);}
.stat-card.blue::before{background:var(--blue);}
.stat-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:18px;margin-bottom:14px;}
.stat-card.red   .stat-icon{background:rgba(192,57,43,0.2);color:var(--crimson-light);}
.stat-card.green .stat-icon{background:rgba(48,209,88,0.15);color:var(--green);}
.stat-card.orange .stat-icon{background:rgba(255,159,10,0.15);color:var(--orange);}
.stat-card.blue  .stat-icon{background:rgba(10,132,255,0.15);color:var(--blue);}
.stat-value{font-size:32px;font-weight:700;color:var(--white);line-height:1;}
.stat-label{font-size:13px;color:var(--text-muted);margin-top:4px;}
.stat-sub{font-size:11px;margin-top:8px;font-weight:600;}
.stat-card.red .stat-sub{color:var(--crimson-light);}
.stat-card.green .stat-sub{color:var(--green);}
.stat-card.orange .stat-sub{color:var(--orange);}
.stat-card.blue .stat-sub{color:var(--blue);}

/* TABLE */
.table-card{background:var(--surface);border:1px solid rgba(255,255,255,0.06);border-radius:16px;overflow:hidden;margin-bottom:24px;}
.table-header{padding:18px 22px;border-bottom:1px solid rgba(255,255,255,0.06);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;}
.table-header h3{font-size:15px;font-weight:700;color:var(--white);}
.table-header p{font-size:12px;color:var(--text-muted);margin-top:2px;}
table{width:100%;border-collapse:collapse;}
thead th{background:rgba(255,255,255,0.03);padding:11px 15px;text-align:left;font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;border-bottom:1px solid rgba(255,255,255,0.05);}
tbody td{padding:13px 15px;font-size:13.5px;color:var(--text-primary);border-bottom:1px solid rgba(255,255,255,0.04);vertical-align:middle;}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover td{background:rgba(255,255,255,0.025);}

/* BADGES */
.badge{display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;}
.badge-pending {background:rgba(255,159,10,0.15);color:var(--orange);border:1px solid rgba(255,159,10,0.3);}
.badge-approved{background:rgba(48,209,88,0.15);color:var(--green);border:1px solid rgba(48,209,88,0.3);}
.badge-rejected{background:rgba(255,69,58,0.15);color:var(--accent);border:1px solid rgba(255,69,58,0.3);}
.badge-active  {background:rgba(10,132,255,0.15);color:var(--blue);border:1px solid rgba(10,132,255,0.3);}
.badge-completed{background:rgba(48,209,88,0.12);color:var(--green);border:1px solid rgba(48,209,88,0.25);}

/* BUTTONS */
.btn{display:inline-flex;align-items:center;gap:6px;padding:7px 13px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;border:none;text-decoration:none;transition:all .18s;font-family:'DM Sans',sans-serif;}
.btn-approve{background:rgba(48,209,88,0.15);color:var(--green);border:1px solid rgba(48,209,88,0.35);}
.btn-approve:hover{background:rgba(48,209,88,0.28);}
.btn-reject{background:rgba(255,69,58,0.15);color:var(--accent);border:1px solid rgba(255,69,58,0.35);}
.btn-reject:hover{background:rgba(255,69,58,0.28);}
.btn-delete{background:rgba(255,69,58,0.1);color:var(--accent);border:1px solid rgba(255,69,58,0.22);}
.btn-delete:hover{background:rgba(255,69,58,0.22);}
.btn-view{background:rgba(10,132,255,0.12);color:var(--blue);border:1px solid rgba(10,132,255,0.25);}
.btn-view:hover{background:rgba(10,132,255,0.22);}
.btn-primary{background:linear-gradient(135deg,var(--crimson),var(--crimson-light));color:white;box-shadow:0 4px 12px rgba(192,57,43,0.35);}
.btn-primary:hover{box-shadow:0 6px 18px rgba(192,57,43,0.5);transform:translateY(-1px);}

.empty-state{text-align:center;padding:40px;color:var(--text-muted);}
.empty-state i{font-size:36px;opacity:.3;display:block;margin-bottom:10px;}
.empty-state p{font-size:14px;}
.section-grid{display:grid;grid-template-columns:1fr 1fr;gap:22px;}
.alert{padding:13px 17px;border-radius:12px;font-size:13.5px;margin-bottom:18px;display:flex;align-items:center;gap:10px;}
.alert-success{background:rgba(48,209,88,0.12);border:1px solid rgba(48,209,88,0.3);color:var(--green);}
.alert-error{background:rgba(255,69,58,0.12);border:1px solid rgba(255,69,58,0.3);color:var(--accent);}
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.75);z-index:999;align-items:center;justify-content:center;}
.modal-overlay.show{display:flex;}
.modal{background:#1C1C1E;border:1px solid rgba(255,255,255,0.1);border-radius:20px;padding:30px;width:500px;max-width:92vw;animation:fadeInM .2s ease;}
@keyframes fadeInM{from{opacity:0;transform:scale(.95)}to{opacity:1;transform:scale(1)}}
.modal h3{font-size:18px;font-weight:700;margin-bottom:14px;color:var(--white);}
.modal input,.modal select,.modal textarea{width:100%;padding:11px 13px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:var(--white);font-size:14px;font-family:'DM Sans',sans-serif;outline:none;margin-bottom:12px;transition:border .2s;}
.modal input:focus,.modal select:focus,.modal textarea:focus{border-color:var(--crimson-light);box-shadow:0 0 0 3px rgba(231,76,60,0.12);}
.modal input::placeholder,.modal textarea::placeholder{color:rgba(255,255,255,0.28);}
.modal label{font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;letter-spacing:1px;display:block;margin-bottom:5px;}
.modal-actions{display:flex;gap:10px;justify-content:flex-end;margin-top:4px;}
.modal select option{background:#2C2C2E;color:white;}
.search-bar{flex:1;min-width:240px;padding:10px 14px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:white;font-size:14px;outline:none;font-family:'DM Sans',sans-serif;}
.search-bar:focus{border-color:var(--crimson-light);}
</style>

<aside class="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon"><i class="fa fa-shield-heart"></i></div>
    <h2>Organ Donation<br>Admin Panel</h2>
    <span>Management System</span>
  </div>
  <nav class="nav-section" style="margin-top:8px;">
    <div class="nav-label">Overview</div>
    <a href="admin_dashboard.php" class="nav-link <?= isActive('admin_dashboard.php',$current) ?>">
      <i class="fa fa-grid-2"></i> Dashboard
    </a>
    <div class="nav-label" style="margin-top:14px;">Users</div>
    <a href="manage_donors.php" class="nav-link <?= isActive('manage_donors.php',$current) ?>">
      <i class="fa fa-users"></i> Manage Donors
      <?php if($pd>0) echo "<span class='nbadge'>$pd</span>"; ?>
    </a>
    <a href="manage_hospitals.php" class="nav-link <?= isActive('manage_hospitals.php',$current) ?>">
      <i class="fa fa-hospital"></i> Manage Hospitals
      <?php if($ph>0) echo "<span class='nbadge'>$ph</span>"; ?>
    </a>
    <div class="nav-label" style="margin-top:14px;">Operations</div>
    <a href="manage_organs.php" class="nav-link <?= isActive('manage_organs.php',$current) ?>">
      <i class="fa fa-heart-pulse"></i> Organ Management
    </a>
    <a href="organ_requests.php" class="nav-link <?= isActive('organ_requests.php',$current) ?>">
      <i class="fa fa-file-medical"></i> Organ Requests
      <?php if($pr>0) echo "<span class='nbadge'>$pr</span>"; ?>
    </a>
    <a href="manage_operations.php" class="nav-link <?= isActive('manage_operations.php',$current) ?>">
      <i class="fa fa-scalpel"></i> Operations
    </a>
    <a href="brain_death.php" class="nav-link <?= isActive('brain_death.php',$current) ?>">
      <i class="fa fa-brain"></i> Brain Death Cases
      <?php if($pb>0) echo "<span class='nbadge'>$pb</span>"; ?>
    </a>
    <a href="blood_alerts.php" class="nav-link <?= isActive('blood_alerts.php',$current) ?>">
      <i class="fa fa-droplet"></i> Blood Alerts
    </a>
    <div class="nav-label" style="margin-top:14px;">Reports</div>
    <a href="donation_history.php" class="nav-link <?= isActive('donation_history.php',$current) ?>">
      <i class="fa fa-clock-rotate-left"></i> Donation History
    </a>
  </nav>
  <div class="sidebar-footer">
    <div class="admin-info">
      <div class="admin-avatar"><i class="fa fa-user-shield"></i></div>
      <div class="admin-info-text">
        <p><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></p>
        <span>Super Admin</span>
      </div>
    </div>
    <a href="admin_logout.php" class="logout-btn"><i class="fa fa-right-from-bracket"></i> Logout</a>
  </div>
</aside>
