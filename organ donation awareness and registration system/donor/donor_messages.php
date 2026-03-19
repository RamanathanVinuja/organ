<?php
include '../db.php';
session_start();

if (!isset($_SESSION['donor_id']))            { header("Location: login.php");  exit(); }
if ($_SESSION['donor_status'] !== 'Approved') { header("Location: pending.php"); exit(); }

$did   = (int)$_SESSION['donor_id'];
$dname = $_SESSION['donor_name'];

/* sidebar + topbar need these */
$sql1    = "SELECT COUNT(*) AS c FROM notifications WHERE donor_id='$did' AND status='Unread'";
$result1 = mysqli_query($conn, $sql1);
$row1    = mysqli_fetch_assoc($result1);
$nc      = $row1['c'];

$sql2    = "SELECT COUNT(*) AS c FROM organ_requests WHERE donor_id='$did' AND donor_response IS NULL AND status='Pending'";
$result2 = mysqli_query($conn, $sql2);
$row2    = mysqli_fetch_assoc($result2);
$pr      = $row2['c'];

/* get admin id */
$admin_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT admin_id FROM admins LIMIT 1"));
$admin_id  = $admin_row ? (int)$admin_row['admin_id'] : 1;

$flash = ''; $flash_type = '';

/* ── SEND ──────────────────────────────────────────────────── */
if (isset($_POST['send'])) {
    $subject = mysqli_real_escape_string($conn, trim($_POST['subject']));
    $body    = mysqli_real_escape_string($conn, trim($_POST['body']));
    if (!$subject || !$body) {
        $flash = 'Please enter both a subject and message.';
        $flash_type = 'error';
    } else {
        mysqli_query($conn,
            "INSERT INTO messages(from_type,from_id,to_type,to_id,subject,body,is_read)
             VALUES('donor',$did,'admin',$admin_id,'$subject','$body',0)");
        $flash = 'Message sent to Admin!';
        $flash_type = 'success';
    }
}

/* ── DELETE ────────────────────────────────────────────────── */
if (isset($_GET['del'])) {
    $delmid = (int)$_GET['del'];
    mysqli_query($conn,
        "DELETE FROM messages WHERE msg_id=$delmid
         AND ((from_type='donor' AND from_id=$did)
           OR (to_type='donor'   AND to_id=$did))");
    header("Location: messages.php"); exit();
} 

/* ── MARK ALL INBOX READ ───────────────────────────────────── */
if (isset($_GET['markall'])) {
    mysqli_query($conn,
        "UPDATE messages SET is_read=1 WHERE to_type='donor' AND to_id=$did AND is_read=0");
    header("Location: messages.php"); exit();
}

/* ── Tab ───────────────────────────────────────────────────── */
$tab = (($_GET['tab'] ?? 'inbox') === 'sent') ? 'sent' : 'inbox';

/* auto-mark inbox as read when tab opens */
if ($tab === 'inbox') {
    mysqli_query($conn,
        "UPDATE messages SET is_read=1 WHERE to_type='donor' AND to_id=$did AND is_read=0");
}

/* ── View single ───────────────────────────────────────────── */
$view_id  = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$view_msg = null;
if ($view_id) {
    $view_msg = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM messages WHERE msg_id=$view_id
         AND ((from_type='donor' AND from_id=$did)
           OR (to_type='donor'   AND to_id=$did))"));
    if ($view_msg) {
        mysqli_query($conn,
            "UPDATE messages SET is_read=1
             WHERE msg_id=$view_id AND to_type='donor' AND to_id=$did");
    }
}

/* ── Fetch list ─────────────────────────────────────────────── */
if ($tab === 'inbox') {
    $list = mysqli_query($conn,
        "SELECT * FROM messages WHERE to_type='donor' AND to_id=$did ORDER BY sent_at DESC");
} else {
    $list = mysqli_query($conn,
        "SELECT * FROM messages WHERE from_type='donor' AND from_id=$did ORDER BY sent_at DESC");
}

/* ── Unread count (re-query after auto-mark) ─────────────────── */
$unread = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) c FROM messages WHERE to_type='donor' AND to_id=$did AND is_read=0"))['c'] ?? 0;

$page_title = 'Messages';
$page_sub   = 'Inbox & communication with Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Messages — Donor Portal</title>
<?php include 'sidebar.php'; ?>
<style>
/* two-pane */
.msg-wrap{display:grid;grid-template-columns:300px 1fr;gap:20px;align-items:start;}

/* list pane */
.msg-pane{background:#fff;border:1px solid #e8ecef;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04);}
.pane-hdr{padding:12px 16px;border-bottom:1px solid #f0f0f0;background:#f9fafb;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:6px;}
.pane-hdr h3{font-size:13px;font-weight:700;color:#083344;display:flex;align-items:center;gap:6px;margin:0;}
.tab-btns{display:flex;gap:4px;}
.tpill{padding:4px 11px;border-radius:20px;font-size:11px;font-weight:600;text-decoration:none;border:1.5px solid #e5e7eb;color:#374151;transition:.15s;display:inline-flex;align-items:center;gap:4px;}
.tpill:hover{border-color:#0f766e;color:#0f766e;}
.tpill.on{background:#0f766e;border-color:#0f766e;color:#fff;}
.nbadge{background:#dc2626;color:#fff;border-radius:20px;font-size:9px;font-weight:700;padding:1px 5px;}

/* rows */
.mrow{display:flex;gap:10px;padding:12px 14px;border-bottom:1px solid #f5f5f5;cursor:pointer;transition:background .12s;text-decoration:none;align-items:flex-start;position:relative;}
.mrow:last-child{border-bottom:none;}
.mrow:hover{background:#fafafa;}
.mrow.sel{background:#f0fdf4;border-left:3px solid #0f766e;}
.mrow.unread{background:#f0fdf4;}
.mav{width:34px;height:34px;border-radius:8px;background:linear-gradient(135deg,#0f766e,#14b8a6);display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#fff;flex-shrink:0;}
.mav.sent{background:linear-gradient(135deg,#2563eb,#3b82f6);}
.msubj{font-size:12.5px;font-weight:600;color:#083344;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:170px;}
.mprev{font-size:11px;color:#9ca3af;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:170px;}
.mtime{font-size:10px;color:#9ca3af;white-space:nowrap;margin-left:auto;flex-shrink:0;padding-top:1px;text-align:right;}
.udot{width:7px;height:7px;border-radius:50%;background:#0f766e;position:absolute;right:11px;top:50%;transform:translateY(-50%);}

/* detail pane */
.detail{background:#fff;border:1px solid #e8ecef;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04);}
.detail-hdr{padding:14px 20px;border-bottom:1px solid #f0f0f0;background:#f9fafb;display:flex;align-items:flex-start;justify-content:space-between;gap:12px;}
.d-subj{font-size:15px;font-weight:700;color:#083344;margin-bottom:3px;}
.d-meta{font-size:11.5px;color:#6b7280;display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.d-body{padding:22px;font-size:14px;color:#374151;line-height:1.8;min-height:140px;white-space:pre-wrap;word-break:break-word;}
.d-actions{padding:12px 20px;border-top:1px solid #f0f0f0;display:flex;gap:8px;}

/* compose */
.compose{padding:20px 22px;}
.compose .fg{margin-bottom:14px;}
.compose label{display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;}
.compose input,.compose textarea{width:100%;padding:10px 13px;background:#f9fafb;border:1.5px solid #e5e7eb;border-radius:8px;color:#083344;font-size:13.5px;font-family:'Poppins',sans-serif;outline:none;transition:border .2s;}
.compose input:focus,.compose textarea:focus{border-color:#0f766e;background:#fff;box-shadow:0 0 0 3px rgba(15,118,110,.1);}
.compose textarea{resize:vertical;min-height:130px;}
.char-row{font-size:11px;color:#9ca3af;text-align:right;margin-top:4px;}

/* empty */
.pane-empty{padding:44px 20px;text-align:center;color:#9ca3af;}
.pane-empty i{font-size:36px;opacity:.28;display:block;margin-bottom:10px;}
.pane-empty p{font-size:13px;}

@media(max-width:900px){.msg-wrap{grid-template-columns:1fr;}}
</style>
</head>
<body>
<div class="main-content">
<?php include 'topbar.php'; ?>
<div class="page-body">

<?php if ($flash): ?>
<div class="alert alert-<?= $flash_type ?>" style="margin-bottom:16px;">
    <i class="fa fa-<?= $flash_type==='success'?'check-circle':'circle-exclamation' ?>"></i>
    <?= htmlspecialchars($flash) ?>
</div>
<?php endif; ?>

<div class="msg-wrap">

  <!-- ══ LEFT: list ══ -->
  <div>
    <a href="messages.php?compose=1" class="btn btn-primary btn-full" style="margin-bottom:12px;justify-content:center;">
        <i class="fa fa-pen-to-square"></i> New Message to Admin
    </a>

    <div class="msg-pane">
      <div class="pane-hdr">
        <div class="tab-btns">
          <a href="messages.php?tab=inbox" class="tpill <?= $tab==='inbox'?'on':'' ?>">
            <i class="fa fa-inbox"></i> Inbox
            <?php if ($unread > 0 && $tab !== 'inbox'): ?>
              <span class="nbadge"><?= $unread ?></span>
            <?php endif; ?>
          </a>
          <a href="messages.php?tab=sent" class="tpill <?= $tab==='sent'?'on':'' ?>">
            <i class="fa fa-paper-plane"></i> Sent
          </a>
        </div>
        <?php if ($tab === 'inbox'): ?>
        <a href="messages.php?markall=1"
           style="font-size:11px;color:#0f766e;text-decoration:none;font-weight:600;white-space:nowrap;">
            ✓ Mark all read
        </a>
        <?php endif; ?>
      </div>

      <?php if (mysqli_num_rows($list) === 0): ?>
      <div class="pane-empty">
          <i class="fa fa-<?= $tab==='inbox'?'inbox':'paper-plane' ?>"></i>
          <p><?= $tab==='inbox' ? 'No messages from admin yet.' : "You haven't sent any messages yet." ?></p>
      </div>
      <?php else: while ($m = mysqli_fetch_assoc($list)):
          $is_unread = ($tab==='inbox' && !$m['is_read']);
          $is_sel    = ($view_id === (int)$m['msg_id']);
      ?>
      <a href="messages.php?view=<?= $m['msg_id'] ?>&tab=<?= $tab ?>"
         class="mrow <?= $is_sel?'sel':'' ?> <?= $is_unread?'unread':'' ?>">
        <div class="mav <?= $tab==='sent'?'sent':'' ?>">
            <?= $tab==='sent' ? strtoupper(substr($dname,0,1)) : 'A' ?>
        </div>
        <div style="flex:1;min-width:0;">
            <div class="msubj"><?= htmlspecialchars($m['subject']) ?></div>
            <div class="mprev"><?= htmlspecialchars(substr($m['body'],0,50)) ?>…</div>
        </div>
        <div class="mtime">
            <?= date('d M', strtotime($m['sent_at'])) ?><br>
            <span style="font-size:9px;"><?= date('h:i A', strtotime($m['sent_at'])) ?></span>
        </div>
        <?php if ($is_unread): ?><span class="udot"></span><?php endif; ?>
      </a>
      <?php endwhile; endif; ?>
    </div><!-- /msg-pane -->
  </div>

  <!-- ══ RIGHT: detail / compose ══ -->
  <div class="detail">

    <?php if (isset($_GET['compose']) || $flash_type === 'success'): ?>
    <!-- COMPOSE -->
    <div class="detail-hdr">
      <div>
        <div class="d-subj">New Message</div>
        <div class="d-meta"><i class="fa fa-user-shield"></i> To: System Admin</div>
      </div>
      <a href="messages.php" class="btn btn-outline btn-sm"><i class="fa fa-arrow-left"></i> Back</a>
    </div>
    <form method="POST">
      <div class="compose">
        <div class="fg">
          <label>Subject *</label>
          <input type="text" name="subject" id="subj" maxlength="200" required
                 placeholder="e.g. Question about my organ request status"
                 value="<?= htmlspecialchars($_POST['subject'] ?? ($_GET['re'] ?? '')) ?>">
        </div>
        <div class="fg">
          <label>Message *</label>
          <textarea name="body" id="bodyTxt" maxlength="2000" required
                    placeholder="Write your message to the admin here..."><?= htmlspecialchars($_POST['body'] ?? '') ?></textarea>
          <div class="char-row"><span id="cc">0</span> / 2000</div>
        </div>
        <div style="display:flex;gap:10px;">
          <button type="submit" name="send" class="btn btn-primary">
            <i class="fa fa-paper-plane"></i> Send Message
          </button>
          <a href="messages.php" class="btn btn-outline">Cancel</a>
        </div>
      </div>
    </form>

    <?php elseif ($view_msg): ?>
    <!-- VIEW MESSAGE -->
    <div class="detail-hdr">
      <div>
        <div class="d-subj"><?= htmlspecialchars($view_msg['subject']) ?></div>
        <div class="d-meta">
          <?php if ($view_msg['from_type']==='donor'): ?>
            <span><i class="fa fa-user"></i> You → Admin</span>
          <?php else: ?>
            <span><i class="fa fa-user-shield"></i> Admin → You</span>
          <?php endif; ?>
          <span><i class="fa fa-clock"></i> <?= date('d M Y, h:i A', strtotime($view_msg['sent_at'])) ?></span>
        </div>
      </div>
      <a href="messages.php?tab=<?= $tab ?>" class="btn btn-outline btn-sm">
        <i class="fa fa-arrow-left"></i> Back
      </a>
    </div>
    <div class="d-body"><?= htmlspecialchars($view_msg['body']) ?></div>
    <div class="d-actions">
      <a href="messages.php?compose=1&re=<?= urlencode('Re: '.str_replace('Re: ','',$view_msg['subject'])) ?>"
         class="btn btn-primary btn-sm"><i class="fa fa-reply"></i> Reply</a>
      <a href="messages.php?del=<?= $view_msg['msg_id'] ?>&tab=<?= $tab ?>"
         class="btn btn-reject btn-sm"
         onclick="return confirm('Delete this message permanently?')">
        <i class="fa fa-trash"></i> Delete
      </a>
    </div>

    <?php else: ?>
    <!-- DEFAULT -->
    <div class="pane-empty" style="padding:60px 20px;">
        <i class="fa fa-envelope-open-text"></i>
        <p style="font-size:14px;margin-bottom:16px;">
            Select a message to read,<br>or write a new message to Admin.
        </p>
        <a href="messages.php?compose=1" class="btn btn-primary">
            <i class="fa fa-pen-to-square"></i> Compose Message
        </a>
    </div>
    <?php endif; ?>

  </div><!-- /detail -->
</div><!-- /msg-wrap -->

</div></div>
<script>
const ta=document.getElementById('bodyTxt'), cc=document.getElementById('cc');
if(ta&&cc){
    cc.textContent=ta.value.length;
    ta.addEventListener('input',()=>{
        cc.textContent=ta.value.length;
        cc.style.color=ta.value.length>1800?'#dc2626':'#9ca3af';
    });
}
</script>
</body>
</html>
