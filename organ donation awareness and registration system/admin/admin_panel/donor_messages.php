<?php
session_start();
include '../../db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: admin_login.php"); exit(); }

$admin_id = (int)$_SESSION['admin_id'];
$flash = ''; $flash_type = '';

/* ── REPLY ──────────────────────────────────────────────────── */
if (isset($_POST['reply'])) {
    $to_donor = (int)$_POST['to_donor'];
    $subject  = mysqli_real_escape_string($conn, trim($_POST['subject']));
    $body     = mysqli_real_escape_string($conn, trim($_POST['body']));
    if ($subject && $body && $to_donor) {
        mysqli_query($conn,
            "INSERT INTO messages(from_type,from_id,to_type,to_id,subject,body,is_read)
             VALUES('admin',$admin_id,'donor',$to_donor,'$subject','$body',0)");
        // Also insert notification for the donor
        mysqli_query($conn,
            "INSERT INTO notifications(donor_id,message,status)
             VALUES($to_donor,'Admin sent you a message: ".mysqli_real_escape_string($conn,$subject)."','Unread')");
        $flash = 'Reply sent to donor!'; $flash_type = 'success';
    } else {
        $flash = 'Please fill in all fields.'; $flash_type = 'error';
    }
}

/* ── DELETE ─────────────────────────────────────────────────── */
if (isset($_GET['del'])) {
    mysqli_query($conn, "DELETE FROM messages WHERE msg_id=".(int)$_GET['del']);
    header("Location: donor_messages.php"); exit();
}

/* ── Mark all read ──────────────────────────────────────────── */
if (isset($_GET['markall'])) {
    mysqli_query($conn,
        "UPDATE messages SET is_read=1 WHERE to_type='admin' AND to_id=$admin_id AND is_read=0");
    header("Location: donor_messages.php"); exit();
}

/* ── Tab ────────────────────────────────────────────────────── */
$tab = (($_GET['tab'] ?? 'inbox') === 'sent') ? 'sent' : 'inbox';
if ($tab === 'inbox') {
    mysqli_query($conn,
        "UPDATE messages SET is_read=1 WHERE to_type='admin' AND to_id=$admin_id AND is_read=0");
}

/* ── View single ────────────────────────────────────────────── */
$view_id  = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$view_msg = null;
$view_donor = null;
if ($view_id) {
    $view_msg = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT m.*, d.full_name AS donor_name, d.donor_id
         FROM messages m
         LEFT JOIN donors d ON (m.from_type='donor' AND m.from_id=d.donor_id)
                             OR (m.to_type='donor'   AND m.to_id=d.donor_id)
         WHERE m.msg_id=$view_id
         LIMIT 1"));
    if ($view_msg) {
        mysqli_query($conn,
            "UPDATE messages SET is_read=1 WHERE msg_id=$view_id AND to_type='admin'");
    }
}

/* ── Fetch list ─────────────────────────────────────────────── */
if ($tab === 'inbox') {
    $list = mysqli_query($conn,
        "SELECT m.*, d.full_name AS donor_name
         FROM messages m
         LEFT JOIN donors d ON m.from_id=d.donor_id AND m.from_type='donor'
         WHERE m.to_type='admin' AND m.to_id=$admin_id
         ORDER BY m.sent_at DESC");
} else {
    $list = mysqli_query($conn,
        "SELECT m.*, d.full_name AS donor_name
         FROM messages m
         LEFT JOIN donors d ON m.to_id=d.donor_id AND m.to_type='donor'
         WHERE m.from_type='admin' AND m.from_id=$admin_id
         ORDER BY m.sent_at DESC");
}

$unread = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) c FROM messages WHERE to_type='admin' AND to_id=$admin_id AND is_read=0"))['c'] ?? 0;

$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Donor Messages — Admin Panel</title>
<?php include 'sidebar.php'; ?>
<style>
.msg-wrap{display:grid;grid-template-columns:300px 1fr;gap:20px;align-items:start;}
.msg-pane{background:#fff;border:1px solid #e8ecef;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04);}
.pane-hdr{padding:12px 16px;border-bottom:1px solid #f0f0f0;background:#f9fafb;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:6px;}
.pane-hdr h3{font-size:13px;font-weight:700;color:#083344;margin:0;display:flex;align-items:center;gap:6px;}
.tab-btns{display:flex;gap:4px;}
.tpill{padding:4px 11px;border-radius:20px;font-size:11px;font-weight:600;text-decoration:none;border:1.5px solid #e5e7eb;color:#374151;transition:.15s;display:inline-flex;align-items:center;gap:4px;}
.tpill:hover{border-color:#0f766e;color:#0f766e;}
.tpill.on{background:#0f766e;border-color:#0f766e;color:#fff;}
.nbadge{background:#dc2626;color:#fff;border-radius:20px;font-size:9px;font-weight:700;padding:1px 5px;}
.mrow{display:flex;gap:10px;padding:12px 14px;border-bottom:1px solid #f5f5f5;cursor:pointer;transition:background .12s;text-decoration:none;align-items:flex-start;position:relative;}
.mrow:last-child{border-bottom:none;}
.mrow:hover{background:#fafafa;}
.mrow.sel{background:#f0fdf4;border-left:3px solid #0f766e;}
.mrow.unread{background:#f0fdf4;}
.mav{width:34px;height:34px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#fff;flex-shrink:0;background:linear-gradient(135deg,#0f766e,#14b8a6);}
.mav.sent{background:linear-gradient(135deg,#083344,#0f766e);}
.msubj{font-size:12.5px;font-weight:600;color:#083344;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:165px;}
.mdname{font-size:10px;color:#0f766e;font-weight:600;margin-bottom:1px;}
.mprev{font-size:11px;color:#9ca3af;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:165px;}
.mtime{font-size:10px;color:#9ca3af;white-space:nowrap;margin-left:auto;flex-shrink:0;text-align:right;}
.udot{width:7px;height:7px;border-radius:50%;background:#0f766e;position:absolute;right:11px;top:50%;transform:translateY(-50%);}
.detail{background:#fff;border:1px solid #e8ecef;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04);}
.detail-hdr{padding:14px 20px;border-bottom:1px solid #f0f0f0;background:#f9fafb;display:flex;align-items:flex-start;justify-content:space-between;gap:12px;}
.d-subj{font-size:15px;font-weight:700;color:#083344;margin-bottom:3px;}
.d-meta{font-size:11.5px;color:#6b7280;display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.d-body{padding:22px;font-size:14px;color:#374151;line-height:1.8;min-height:130px;white-space:pre-wrap;word-break:break-word;}
.d-actions{padding:12px 20px;border-top:1px solid #f0f0f0;}
.reply-form{padding:16px 20px;border-top:1px solid #f0f0f0;background:#f9fafb;}
.reply-form label{font-size:12px;font-weight:600;color:#374151;display:block;margin-bottom:6px;}
.reply-form input,.reply-form textarea{width:100%;padding:9px 12px;background:#fff;border:1.5px solid #e5e7eb;border-radius:8px;color:#083344;font-size:13px;font-family:inherit;outline:none;transition:border .2s;margin-bottom:10px;}
.reply-form input:focus,.reply-form textarea:focus{border-color:#0f766e;box-shadow:0 0 0 3px rgba(15,118,110,.1);}
.reply-form textarea{resize:vertical;min-height:100px;}
.pane-empty{padding:44px 20px;text-align:center;color:#9ca3af;}
.pane-empty i{font-size:36px;opacity:.28;display:block;margin-bottom:10px;}
@media(max-width:900px){.msg-wrap{grid-template-columns:1fr;}}
</style>
</head>
<body>
<div class="main-content">
<div class="topbar">
    <div class="topbar-title">
        <h1><i class="fa fa-envelope" style="color:#0f766e;margin-right:8px;"></i>Donor Messages</h1>
        <p>Read and reply to messages from donors</p>
    </div>
    <?php if($unread>0): ?>
    <div style="background:#fee2e2;color:#991b1b;padding:7px 14px;border-radius:8px;font-size:13px;font-weight:600;display:flex;align-items:center;gap:6px;">
        <i class="fa fa-bell"></i> <?=$unread?> unread message<?=$unread!==1?'s':''?>
    </div>
    <?php endif; ?>
</div>
<div class="page-body">

<?php if($flash): ?>
<div class="alert alert-<?=$flash_type?>" style="margin-bottom:16px;">
    <i class="fa fa-<?=$flash_type==='success'?'check-circle':'circle-exclamation'?>"></i>
    <?=htmlspecialchars($flash)?>
</div>
<?php endif; ?>

<div class="msg-wrap">

  <!-- LEFT: list -->
  <div class="msg-pane">
    <div class="pane-hdr">
      <div class="tab-btns">
        <a href="donor_messages.php?tab=inbox" class="tpill <?=$tab==='inbox'?'on':''?>">
          <i class="fa fa-inbox"></i> Inbox
          <?php if($unread>0&&$tab!=='inbox'): ?>
            <span class="nbadge"><?=$unread?></span>
          <?php endif; ?>
        </a>
        <a href="donor_messages.php?tab=sent" class="tpill <?=$tab==='sent'?'on':''?>">
          <i class="fa fa-paper-plane"></i> Sent
        </a>
      </div>
      <?php if($tab==='inbox'): ?>
      <a href="donor_messages.php?markall=1"
         style="font-size:11px;color:#0f766e;text-decoration:none;font-weight:600;white-space:nowrap;">✓ All read</a>
      <?php endif; ?>
    </div>

    <?php if(mysqli_num_rows($list)===0): ?>
    <div class="pane-empty">
        <i class="fa fa-<?=$tab==='inbox'?'inbox':'paper-plane'?>"></i>
        <p><?=$tab==='inbox'?'No messages from donors yet.':"No replies sent yet."?></p>
    </div>
    <?php else: while($m=mysqli_fetch_assoc($list)):
        $is_unread=($tab==='inbox'&&!$m['is_read']);
        $is_sel=($view_id===(int)$m['msg_id']);
    ?>
    <a href="donor_messages.php?view=<?=$m['msg_id']?>&tab=<?=$tab?>"
       class="mrow <?=$is_sel?'sel':''?> <?=$is_unread?'unread':''?>">
      <div class="mav <?=$tab==='sent'?'sent':''?>">
          <?=$tab==='inbox'?strtoupper(substr($m['donor_name']??'D',0,1)):'A'?>
      </div>
      <div style="flex:1;min-width:0;">
          <div class="mdname"><?=htmlspecialchars($m['donor_name']??'Donor')?></div>
          <div class="msubj"><?=htmlspecialchars($m['subject'])?></div>
          <div class="mprev"><?=htmlspecialchars(substr($m['body'],0,45))?>…</div>
      </div>
      <div class="mtime">
          <?=date('d M',strtotime($m['sent_at']))?><br>
          <span style="font-size:9px;"><?=date('h:i A',strtotime($m['sent_at']))?></span>
      </div>
      <?php if($is_unread): ?><span class="udot"></span><?php endif; ?>
    </a>
    <?php endwhile; endif; ?>
  </div>

  <!-- RIGHT: detail -->
  <div class="detail">
    <?php if($view_msg): ?>
    <div class="detail-hdr">
      <div>
        <div class="d-subj"><?=htmlspecialchars($view_msg['subject'])?></div>
        <div class="d-meta">
          <?php if($view_msg['from_type']==='donor'): ?>
            <span><i class="fa fa-user"></i> From: <strong><?=htmlspecialchars($view_msg['donor_name']??'Donor')?></strong></span>
          <?php else: ?>
            <span><i class="fa fa-user-shield"></i> You → <strong><?=htmlspecialchars($view_msg['donor_name']??'Donor')?></strong></span>
          <?php endif; ?>
          <span><i class="fa fa-clock"></i> <?=date('d M Y, h:i A',strtotime($view_msg['sent_at']))?></span>
        </div>
      </div>
      <div style="display:flex;gap:6px;">
        <a href="donor_messages.php?tab=<?=$tab?>" class="btn btn-outline btn-sm"><i class="fa fa-arrow-left"></i> Back</a>
        <a href="donor_messages.php?del=<?=$view_msg['msg_id']?>&tab=<?=$tab?>"
           class="btn btn-reject btn-sm"
           onclick="return confirm('Delete this message?')">
           <i class="fa fa-trash"></i>
        </a>
      </div>
    </div>

    <div class="d-body"><?=htmlspecialchars($view_msg['body'])?></div>

    <!-- Reply form (only when viewing a message from a donor) -->
    <?php
    // Determine donor_id to reply to
    $reply_to_donor = null;
    if ($view_msg['from_type']==='donor') $reply_to_donor = (int)$view_msg['from_id'];
    elseif ($view_msg['to_type']==='donor') $reply_to_donor = (int)$view_msg['to_id'];
    ?>
    <?php if($reply_to_donor): ?>
    <div class="reply-form">
        <div style="font-size:13px;font-weight:700;color:#083344;margin-bottom:12px;display:flex;align-items:center;gap:7px;">
            <i class="fa fa-reply" style="color:#0f766e;"></i> Reply to <?=htmlspecialchars($view_msg['donor_name']??'Donor')?>
        </div>
        <form method="POST">
            <input type="hidden" name="to_donor" value="<?=$reply_to_donor?>">
            <label>Subject</label>
            <input type="text" name="subject" required maxlength="200"
                   value="Re: <?=htmlspecialchars(str_replace('Re: ','',$view_msg['subject']))?>">
            <label>Message *</label>
            <textarea name="body" required placeholder="Write your reply..."></textarea>
            <button type="submit" name="reply" class="btn btn-primary">
                <i class="fa fa-paper-plane"></i> Send Reply
            </button>
        </form>
    </div>
    <?php endif; ?>

    <?php else: ?>
    <div class="pane-empty" style="padding:60px 20px;">
        <i class="fa fa-envelope-open-text"></i>
        <p style="font-size:14px;">Select a message from a donor to read and reply.</p>
    </div>
    <?php endif; ?>
  </div>

</div>
</div></div>
</body>
</html>
