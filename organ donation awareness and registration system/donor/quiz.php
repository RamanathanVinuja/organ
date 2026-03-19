<?php
include '../db.php';
session_start();
if (!isset($_SESSION['donor_id']))       { header("Location: login.php");  exit(); }
if ($_SESSION['donor_status']!=='Approved') { header("Location: pending.php"); exit(); }

$did = (int)$_SESSION['donor_id'];
$nc  = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) c FROM notifications WHERE donor_id=$did AND status='Unread'"))['c'] ?? 0;

$allowed_cats  = ['All','Blood Donation','Organ Transplant','Brain Death'];
$allowed_diffs = ['All','Easy','Medium','Hard'];
$cat  = in_array($_GET['cat']  ?? '', $allowed_cats)  ? $_GET['cat']  : 'All';
$diff = in_array($_GET['diff'] ?? '', $allowed_diffs) ? $_GET['diff'] : 'All';

$where = [];
if ($cat  !== 'All') $where[] = "category='"   . mysqli_real_escape_string($conn,$cat)  . "'";
if ($diff !== 'All') $where[] = "difficulty='" . mysqli_real_escape_string($conn,$diff) . "'";
$wsql = $where ? 'WHERE '.implode(' AND ',$where) : '';

$questions = mysqli_query($conn, "SELECT * FROM quiz_questions $wsql ORDER BY RAND() LIMIT 20");
$qs = [];
while ($q = mysqli_fetch_assoc($questions)) $qs[] = $q;

$last     = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT * FROM quiz_results WHERE donor_id=$did ORDER BY taken_at DESC LIMIT 1"));
$total_q  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM quiz_questions"))['c'] ?? 0;
$attempts = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) c FROM quiz_results WHERE donor_id=$did"))['c'] ?? 0;
$best     = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT MAX(score) b, MAX(total) t FROM quiz_results WHERE donor_id=$did"));
$best_pct = ($best && $best['t'] > 0) ? round($best['b']/$best['t']*100) : 0;

$cat_counts = [];
foreach (['Blood Donation','Organ Transplant','Brain Death'] as $c) {
    $e = mysqli_real_escape_string($conn,$c);
    $cat_counts[$c] = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) c FROM quiz_questions WHERE category='$e'"))['c'] ?? 0;
}

$page_title = "Awareness Quiz";
$page_sub   = "Test your organ donation knowledge";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Quiz — Donor Portal</title>
<?php include 'sidebar.php'; ?>
<style>
.filter-bar{background:#fff;border:1px solid #e8ecef;border-radius:12px;padding:16px 20px;margin-bottom:20px;display:flex;gap:24px;flex-wrap:wrap;align-items:center;box-shadow:0 2px 8px rgba(0,0,0,.04);}
.filter-group{display:flex;flex-direction:column;gap:7px;}
.filter-label{font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:1px;}
.filter-pills{display:flex;gap:6px;flex-wrap:wrap;}
.fpill{padding:5px 14px;border-radius:20px;border:1.5px solid #e5e7eb;background:#fff;color:#374151;font-size:12px;font-weight:600;text-decoration:none;transition:all .15s;display:inline-flex;align-items:center;gap:5px;white-space:nowrap;}
.fpill:hover{border-color:#0f766e;color:#0f766e;}
.fpill.active{background:#0f766e;border-color:#0f766e;color:#fff;}
.fpill.easy.active{background:#16a34a;border-color:#16a34a;}
.fpill.medium.active{background:#d97706;border-color:#d97706;}
.fpill.hard.active{background:#dc2626;border-color:#dc2626;}
.cat-count{display:inline-flex;align-items:center;justify-content:center;border-radius:20px;font-size:10px;font-weight:700;padding:1px 6px;min-width:18px;background:#f0f0f0;color:#9ca3af;}
.fpill.active .cat-count{background:rgba(255,255,255,.25);color:inherit;}
.vdiv{width:1px;background:#e5e7eb;align-self:stretch;}

.quiz-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px;}
.qsc{background:#fff;border:1px solid #e8ecef;border-radius:10px;padding:14px 16px;border-left:4px solid #0f766e;box-shadow:0 1px 4px rgba(0,0,0,.04);}
.qsc.blue{border-left-color:#2563eb;} .qsc.gold{border-left-color:#d97706;} .qsc.red{border-left-color:#dc2626;}
.qsc-val{font-size:22px;font-weight:700;color:#083344;line-height:1;}
.qsc-lbl{font-size:11px;color:#6b7280;margin-top:4px;}

.progress-wrap{background:#fff;border:1px solid #e8ecef;border-radius:12px;padding:14px 20px;margin-bottom:18px;display:none;box-shadow:0 2px 8px rgba(0,0,0,.04);}
.prog-top{display:flex;justify-content:space-between;font-size:12px;color:#6b7280;margin-bottom:8px;font-weight:600;}
.prog-bar{height:8px;background:#f0f0f0;border-radius:4px;overflow:hidden;}
.prog-fill{height:100%;background:linear-gradient(90deg,#0f766e,#14b8a6);border-radius:4px;transition:width .4s cubic-bezier(.4,0,.2,1);width:0%;}

.q-card{background:#fff;border-radius:12px;border:1px solid #e8ecef;padding:20px;margin-bottom:12px;box-shadow:0 2px 6px rgba(0,0,0,.04);transition:border-color .2s;}
.q-card.answered{border-left:4px solid #0f766e;}
.q-meta{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;flex-wrap:wrap;gap:6px;}
.q-num{font-size:11px;font-weight:700;color:#0f766e;text-transform:uppercase;letter-spacing:1px;}
.cat-badge{font-size:10px;font-weight:600;padding:2px 8px;border-radius:20px;background:#dbeafe;color:#1e40af;}
.diff-badge{font-size:10px;font-weight:700;padding:2px 9px;border-radius:20px;}
.diff-Easy{background:#d1fae5;color:#065f46;} .diff-Medium{background:#fef3c7;color:#92400e;} .diff-Hard{background:#fee2e2;color:#991b1b;}
.q-text{font-size:15px;font-weight:600;color:#083344;margin-bottom:14px;line-height:1.5;}
.opt{background:#f9fafb;border:1.5px solid #e5e7eb;border-radius:8px;padding:11px 14px;margin-bottom:7px;cursor:pointer;font-size:13px;color:#374151;transition:all .18s;display:flex;align-items:center;gap:10px;user-select:none;}
.opt:hover{border-color:#0f766e;background:#f0fdf4;}
.opt.correct{border-color:#16a34a;background:#d1fae5;color:#065f46;font-weight:600;}
.opt.wrong{border-color:#dc2626;background:#fee2e2;color:#991b1b;}
.opt input{accent-color:#0f766e;flex-shrink:0;}
.opt-ltr{width:22px;height:22px;border-radius:6px;background:#e5e7eb;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;flex-shrink:0;transition:.18s;}
.opt.correct .opt-ltr{background:#16a34a;color:#fff;} .opt.wrong .opt-ltr{background:#dc2626;color:#fff;}
.exp-box{display:none;margin-top:10px;padding:11px 14px;background:#f0fdf4;border-radius:8px;font-size:13px;color:#065f46;border:1px solid #a7f3d0;line-height:1.6;}

.result-panel{display:none;background:#fff;border:1px solid #e8ecef;border-radius:14px;padding:36px;text-align:center;margin-top:20px;box-shadow:0 4px 18px rgba(0,0,0,.07);}
.r-ring{width:110px;height:110px;border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;margin:0 auto 18px;box-shadow:0 6px 20px rgba(15,118,110,.25);}
.r-score{font-size:26px;font-weight:700;color:#fff;line-height:1;}
.r-tot{font-size:13px;color:rgba(255,255,255,.75);}
.r-title{font-size:22px;font-weight:700;color:#083344;margin-bottom:6px;}
.r-pct{font-size:28px;font-weight:700;margin-bottom:6px;}
.r-msg{font-size:14px;color:#6b7280;margin-bottom:20px;}
.r-bands{display:flex;justify-content:center;gap:8px;flex-wrap:wrap;margin-bottom:22px;}
.r-band{padding:5px 15px;border-radius:20px;font-size:13px;font-weight:600;}
.r-band.pass{background:#d1fae5;color:#065f46;} .r-band.fail{background:#fee2e2;color:#991b1b;} .r-band.info{background:#dbeafe;color:#1e40af;}
.r-actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;}

.empty-quiz{background:#fff;border:1px solid #e8ecef;border-radius:12px;padding:44px 20px;text-align:center;color:#9ca3af;}
.empty-quiz i{font-size:40px;opacity:.3;display:block;margin-bottom:12px;}

@media(max-width:768px){.quiz-stats{grid-template-columns:1fr 1fr;}.filter-bar{gap:14px;}}
</style>
</head>
<body>
<div class="main-content">
<?php include 'topbar.php'; ?>
<div class="page-body">

<!-- Stats -->
<div class="quiz-stats">
    <div class="qsc"><div class="qsc-val"><?=$total_q?></div><div class="qsc-lbl">Total Questions</div></div>
    <div class="qsc blue"><div class="qsc-val"><?=$attempts?></div><div class="qsc-lbl">Times Attempted</div></div>
    <div class="qsc gold"><div class="qsc-val"><?=$best_pct?>%</div><div class="qsc-lbl">Your Best Score</div></div>
    <div class="qsc red"><div class="qsc-val"><?=count($qs)?></div><div class="qsc-lbl">Questions This Round</div></div>
</div>

<!-- Last attempt -->
<?php if($last): ?>
<div class="alert alert-info" style="margin-bottom:18px;">
    <i class="fa fa-trophy"></i> Last attempt: <strong><?=$last['score']?>/<?=$last['total']?></strong>
    — <?=$last['passed']?'✅ Passed':'❌ Try again'?> &nbsp;·&nbsp; <?=date('d M Y',strtotime($last['taken_at']))?>
</div>
<?php endif; ?>

<!-- Filter bar -->
<div class="filter-bar">
    <div class="filter-group">
        <div class="filter-label"><i class="fa fa-tag"></i> Category</div>
        <div class="filter-pills">
            <?php
            $icons=['All'=>'🔁','Blood Donation'=>'🩸','Organ Transplant'=>'🫀','Brain Death'=>'🧠'];
            foreach($allowed_cats as $c):
                $cnt = $c==='All' ? $total_q : ($cat_counts[$c]??0);
                $url = '?cat='.urlencode($c).'&diff='.urlencode($diff);
            ?>
            <a href="<?=$url?>" class="fpill <?=$cat===$c?'active':''?>">
                <?=$icons[$c]?> <?=htmlspecialchars($c)?> <span class="cat-count"><?=$cnt?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="vdiv"></div>
    <div class="filter-group">
        <div class="filter-label"><i class="fa fa-signal"></i> Difficulty</div>
        <div class="filter-pills">
            <?php
            $dicons=['All'=>'⚡','Easy'=>'🟢','Medium'=>'🟡','Hard'=>'🔴'];
            foreach($allowed_diffs as $d):
                $url='?cat='.urlencode($cat).'&diff='.urlencode($d);
            ?>
            <a href="<?=$url?>" class="fpill <?=strtolower($d)?> <?=$diff===$d?'active':''?>">
                <?=$dicons[$d]?> <?=$d?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Progress bar -->
<div class="progress-wrap" id="progWrap">
    <div class="prog-top">
        <span id="progTxt">0 of <?=count($qs)?> answered</span>
        <span id="progPct">0%</span>
    </div>
    <div class="prog-bar"><div class="prog-fill" id="progFill"></div></div>
</div>

<!-- Questions -->
<?php if(empty($qs)): ?>
<div class="empty-quiz">
    <i class="fa fa-question-circle"></i>
    <p>No questions found for the selected filters.</p>
    <a href="quiz.php" class="btn btn-outline" style="margin-top:14px;display:inline-flex;align-items:center;gap:6px;">
        <i class="fa fa-rotate"></i> Clear Filters
    </a>
</div>

<?php else: ?>
<form id="quizForm">
<?php foreach($qs as $i=>$q): ?>
<div class="q-card" id="card_<?=$q['q_id']?>">
    <div class="q-meta">
        <div style="display:flex;align-items:center;gap:7px;">
            <span class="q-num">Q<?=$i+1?> / <?=count($qs)?></span>
            <span class="cat-badge"><?=htmlspecialchars($q['category']??'General')?></span>
        </div>
        <span class="diff-badge diff-<?=htmlspecialchars($q['difficulty']??'Easy')?>">
            <?=htmlspecialchars($q['difficulty']??'Easy')?>
        </span>
    </div>
    <div class="q-text"><?=htmlspecialchars($q['question'])?></div>
    <?php foreach(['A','B','C','D'] as $lt):
        $col='opt_'.strtolower($lt);
        if(empty($q[$col])) continue; ?>
    <label class="opt" data-correct="<?=$q['correct']?>" data-letter="<?=$lt?>" data-qid="<?=$q['q_id']?>">
        <input type="radio" name="q<?=$q['q_id']?>" value="<?=$lt?>">
        <span class="opt-ltr"><?=$lt?></span>
        <span><?=htmlspecialchars($q[$col])?></span>
    </label>
    <?php endforeach; ?>
    <?php if(!empty($q['explanation'])): ?>
    <div class="exp-box" id="exp_<?=$q['q_id']?>">
        <i class="fa fa-lightbulb"></i> <?=htmlspecialchars($q['explanation'])?>
    </div>
    <?php endif; ?>
</div>
<?php endforeach; ?>
<button type="button" onclick="submitQuiz()" class="btn btn-primary btn-full" style="margin-top:6px;">
    <i class="fa fa-check-circle"></i> Submit Quiz
</button>
</form>

<div class="result-panel" id="resultPanel">
    <div class="r-ring" id="rRing"><div class="r-score" id="rScore">0</div><div class="r-tot" id="rTot">/0</div></div>
    <div class="r-title" id="rTitle"></div>
    <div class="r-pct"   id="rPct"></div>
    <div class="r-msg"   id="rMsg"></div>
    <div class="r-bands" id="rBands"></div>
    <div class="r-actions">
        <a href="quiz.php?cat=<?=urlencode($cat)?>&diff=<?=urlencode($diff)?>" class="btn btn-primary"><i class="fa fa-redo"></i> Retake</a>
        <a href="quiz.php" class="btn btn-outline"><i class="fa fa-rotate"></i> New Random Quiz</a>
    </div>
</div>
<?php endif; ?>

</div></div>

<?php if(!empty($qs)): ?>
<script>
const CORRECT={}, TOTAL=<?=count($qs)?>;
<?php foreach($qs as $q): ?>CORRECT[<?=$q['q_id']?>]='<?=$q['correct']?>';<?php endforeach; ?>
let answered=0;

document.querySelectorAll('input[type=radio]').forEach(inp=>{
    inp.addEventListener('change',function(){
        const lbl=this.closest('label'), qid=lbl.dataset.qid;
        const letter=lbl.dataset.letter, corr=CORRECT[qid];
        const card=document.getElementById('card_'+qid);
        const was=card.classList.contains('answered');
        document.querySelectorAll('[data-qid="'+qid+'"]').forEach(l=>l.classList.remove('correct','wrong'));
        lbl.classList.add(letter===corr?'correct':'wrong');
        if(letter!==corr){
            const cl=document.querySelector('[data-qid="'+qid+'"][data-letter="'+corr+'"]');
            if(cl) cl.classList.add('correct');
        }
        const exp=document.getElementById('exp_'+qid);
        if(exp) exp.style.display='block';
        if(!was){ card.classList.add('answered'); answered++; updateProg(); }
    });
});

function updateProg(){
    document.getElementById('progWrap').style.display='block';
    const p=Math.round(answered/TOTAL*100);
    document.getElementById('progFill').style.width=p+'%';
    document.getElementById('progTxt').textContent=answered+' of '+TOTAL+' answered';
    document.getElementById('progPct').textContent=p+'%';
}

function submitQuiz(){
    let score=0;
    document.querySelectorAll('[data-correct]').forEach(lbl=>{
        const inp=lbl.querySelector('input');
        if(inp&&inp.checked&&inp.value===lbl.dataset.correct) score++;
    });
    const pct=TOTAL>0?Math.round(score/TOTAL*100):0, passed=pct>=60;
    const col=pct>=80?'#16a34a':pct>=60?'#0f766e':'#dc2626';

    document.getElementById('rScore').textContent=score;
    document.getElementById('rTot').textContent='/'+TOTAL;
    document.getElementById('rRing').style.background=
        'conic-gradient('+col+' '+pct+'%, #e5e7eb '+pct+'%)';
    document.getElementById('rRing').style.boxShadow='0 6px 20px '+col+'44';

    const titles={90:'🏆 Outstanding!',75:'🎉 Well Done!',60:'✅ Passed!',40:'📚 Keep Studying',0:'💡 Let\'s Learn More'};
    const t=[90,75,60,40,0].find(x=>pct>=x);
    document.getElementById('rTitle').textContent=titles[t];
    document.getElementById('rPct').textContent=pct+'%';
    document.getElementById('rPct').style.color=col;
    document.getElementById('rMsg').textContent=passed
        ?'Great job! You passed this quiz.'
        :'You need 60% or above to pass. Review the explanations and try again!';
    document.getElementById('rBands').innerHTML=
        '<span class="r-band '+(passed?'pass':'fail')+'">'+score+'/'+TOTAL+' correct</span>'+
        '<span class="r-band info">'+TOTAL+' questions</span>'+
        '<span class="r-band '+(passed?'pass':'fail')+'">'+(passed?'Passed ✓':'Not passed')+'</span>';

    document.getElementById('resultPanel').style.display='block';
    document.getElementById('quizForm').style.display='none';
    document.getElementById('resultPanel').scrollIntoView({behavior:'smooth',block:'start'});

    const f=document.createElement('form'); f.method='POST'; f.action='save_quiz.php';
    f.innerHTML='<input name="score" value="'+score+'"><input name="total" value="'+TOTAL+'"><input name="passed" value="'+(passed?1:0)+'">';
    document.body.appendChild(f); f.submit();
}
</script>
<?php endif; ?>
</body></html>
