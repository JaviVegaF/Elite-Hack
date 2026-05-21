<?php
require_once 'lang.php';
require_once 'auth.php';
require_once 'db.php';
$page = 'academy';
requireLogin();

$pdo    = getDB();
$userId = currentUser()['id'];
$modId  = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Carga módulo
$modRow = $pdo->prepare("SELECT * FROM academy_modules WHERE id=? AND is_active=1");
$modRow->execute([$modId]);
$modRow = $modRow->fetch();
if (!$modRow) { header('Location: academy.php'); exit; }

// Carga secciones
$sections = $pdo->prepare("SELECT * FROM academy_sections WHERE module_id=? ORDER BY position ASC");
$sections->execute([$modId]);
$sections = $sections->fetchAll();
$totalSections = count($sections);

// Progreso actual 
$tpRow = $pdo->prepare("SELECT * FROM academy_theory_progress WHERE user_id=? AND module_id=?");
$tpRow->execute([$userId, $modId]);
$tpRow = $tpRow->fetch();
$doneSections = $tpRow ? json_decode($tpRow['sections_done'] ?? '[]', true) : [];
$theoryComplete = $tpRow && $tpRow['completed'];
$theoryPoints   = $tpRow && $tpRow['points_awarded'];

// Marcar como visto o responder
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'mark_section') {
        $secId = (int)$_POST['section_id'];
        if (!in_array($secId, $doneSections)) {
            $doneSections[] = $secId;
        }
        $completed = count($doneSections) >= $totalSections;
        $pointsAwarded = $theoryPoints;

        // Dar puntos 
        if ($completed && !$theoryPoints) {
            $pdo->prepare("UPDATE users SET total_score = total_score + ? WHERE id=?")
                ->execute([$modRow['points_theory'], $userId]);
            $pointsAwarded = 1;
        }

        if ($tpRow) {
            $pdo->prepare("UPDATE academy_theory_progress SET sections_done=?, completed=?, points_awarded=?, completed_at=? WHERE user_id=? AND module_id=?")
                ->execute([json_encode($doneSections), $completed?1:0, $pointsAwarded?1:0, $completed?date('Y-m-d H:i:s'):null, $userId, $modId]);
        } else {
            $pdo->prepare("INSERT INTO academy_theory_progress (user_id, module_id, sections_done, completed, points_awarded, completed_at) VALUES (?,?,?,?,?,?)")
                ->execute([$userId, $modId, json_encode($doneSections), $completed?1:0, $pointsAwarded?1:0, $completed?date('Y-m-d H:i:s'):null]);
        }
        echo json_encode(['ok'=>true,'pct'=>round(count($doneSections)/$totalSections*100),'completed'=>$completed,'pts'=>$completed&&!$theoryPoints?$modRow['points_theory']:0]);
        exit;
    }
}

// DAtos del examen
$examPassed = false;
$canTakeExam = false;
$lastAttemptToday = false;
$examMsg = '';

if ($theoryComplete) {
    $passed = $pdo->prepare("SELECT id FROM academy_exam_attempts WHERE user_id=? AND module_id=? AND passed=1 LIMIT 1");
    $passed->execute([$userId, $modId]);
    $examPassed = (bool)$passed->fetch();

    if (!$examPassed) {
        $today = $pdo->prepare("SELECT id FROM academy_exam_attempts WHERE user_id=? AND module_id=? AND DATE(attempted_at)=CURDATE() LIMIT 1");
        $today->execute([$userId, $modId]);
        $lastAttemptToday = (bool)$today->fetch();
        $canTakeExam = !$lastAttemptToday;
    }
}

// Enviar examen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_exam') {
    if (!$theoryComplete)  { $examMsg = 'Complete the theory first.'; goto skip_exam; }
    if ($examPassed)       { $examMsg = 'You already passed this exam.'; goto skip_exam; }
    if ($lastAttemptToday) { $examMsg = 'You already attempted today. Try again tomorrow.'; goto skip_exam; }

    $questions = $pdo->prepare("SELECT * FROM academy_exam_questions WHERE module_id=? ORDER BY id ASC LIMIT 15");
    $questions->execute([$modId]);
    $questions = $questions->fetchAll();

    $correct = 0;
    foreach ($questions as $q) {
        $ans = $_POST['q_' . $q['id']] ?? '';
        if ($ans === $q['correct_opt']) $correct++;
    }
    $pass = $correct >= 12;

    $pointsGiven = 0;
    if ($pass) {
        $pdo->prepare("UPDATE users SET total_score = total_score + ? WHERE id=?")
            ->execute([$modRow['points_exam'], $userId]);
        $pointsGiven = $modRow['points_exam'];
    }

    $pdo->prepare("INSERT INTO academy_exam_attempts (user_id, module_id, score, passed, points_awarded) VALUES (?,?,?,?,?)")
        ->execute([$userId, $modId, $correct, $pass?1:0, $pointsGiven]);

    $examMsg = $pass
        ? "✓ PASSED! {$correct}/15 correct. +{$pointsGiven} pts awarded."
        : "✗ FAILED. {$correct}/15 correct. Need 12 to pass. Try again tomorrow.";
    $examPassed = $pass;
    $lastAttemptToday = true;
    $canTakeExam = false;
}
skip_exam:

// Cargar preguntas del examen 
$examQuestions = [];
if ($canTakeExam) {
    $eq = $pdo->prepare("SELECT * FROM academy_exam_questions WHERE module_id=? ORDER BY id ASC LIMIT 15");
    $eq->execute([$modId]);
    $examQuestions = $eq->fetchAll();
    shuffle($examQuestions);
}

$pct = $totalSections > 0 ? round(count($doneSections)/$totalSections*100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" sizes="32x32" href="image/favicon_io/32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="image/favicon_io/16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="image/favicon_io/apple-touch-icon.png">
    <link rel="manifest" href="image/favicon_io/site.webmanifest">
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>CTF//ARENA — <?= htmlspecialchars($modRow['title']) ?></title>
<link rel="stylesheet" href="style.css"/>
<style>
@keyframes fadeUp{from{opacity:0;transform:translateY(16px);}to{opacity:1;transform:translateY(0);}}
main{position:relative;z-index:1;}

.mod-header{display:flex;align-items:flex-start;gap:24px;margin-bottom:36px;animation:fadeUp .6s ease both;flex-wrap:wrap;}
.mod-circle{flex-shrink:0;}
.mod-meta{flex:1;}
.back-link{font-size:10px;color:var(--dim);text-decoration:none;letter-spacing:2px;display:inline-flex;align-items:center;gap:6px;margin-bottom:12px;transition:color .2s;}
.back-link:hover{color:var(--green);}
.mod-number{font-size:10px;color:var(--dim);letter-spacing:3px;text-transform:uppercase;margin-bottom:4px;}
.mod-title{font-family:var(--title);font-size:clamp(32px,6vw,56px);line-height:1;letter-spacing:2px;color:#fff;margin-bottom:8px;}
.mod-desc-text{font-size:12px;color:var(--dim);line-height:1.7;}
.mod-badges{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap;}
.mbadge{font-size:9px;padding:3px 10px;letter-spacing:1px;border:1px solid;text-transform:uppercase;}
.mbadge.done{color:var(--green);border-color:rgba(0,255,159,.4);}
.mbadge.exam-ok{color:var(--gold);border-color:rgba(255,215,0,.4);}
.mbadge.locked{color:var(--dim);border-color:var(--border);}

/* Barras de progreso */
.prog-bar-wrap{background:var(--border);height:4px;border-radius:2px;margin:16px 0;overflow:hidden;}
.prog-bar-fill{height:4px;background:var(--green);border-radius:2px;transition:width .6s ease;}

/* secciones */
.sections-wrap{display:flex;flex-direction:column;gap:0;margin-bottom:32px;}
.sec-item{border:1px solid var(--border);border-top:none;position:relative;overflow:hidden;animation:fadeUp .5s ease both;}
.sec-item:first-child{border-top:1px solid var(--border);}
.sec-item.done-sec::before{content:'';position:absolute;left:0;top:0;bottom:0;width:3px;background:var(--green);}
.sec-body{padding:24px 28px;font-size:13px;line-height:1.9;color:var(--text);}
.sec-body h3{font-family:var(--display);font-size:13px;letter-spacing:2px;color:var(--green);margin-bottom:14px;text-transform:uppercase;}
.sec-body p{margin-bottom:12px;color:#a0b4c8;}
.sec-body ul,.sec-body ol{margin:0 0 12px 20px;color:#a0b4c8;}
.sec-body li{margin-bottom:6px;}
.sec-body code{font-family:var(--mono);font-size:12px;background:rgba(0,255,159,.06);border:1px solid rgba(0,255,159,.15);padding:2px 6px;color:var(--green);}
.sec-body strong{color:#fff;}
.sec-body table{font-size:11px;}
.sec-mark{display:flex;justify-content:flex-end;padding:0 28px 16px;}
.mark-btn{font-family:var(--display);font-size:9px;letter-spacing:2px;padding:7px 18px;border:none;cursor:pointer;text-transform:uppercase;transition:all .2s;background:var(--green);color:#080b10;clip-path:polygon(6px 0%,100% 0%,calc(100% - 6px) 100%,0% 100%);}
.mark-btn:hover{background:#fff;}
.mark-btn:disabled{opacity:.5;cursor:not-allowed;}
.mark-btn.marked{background:rgba(0,255,159,.1);color:var(--green);border:1px solid rgba(0,255,159,.3);clip-path:none;}

/* Preguntas de las secciones */
.question-block{background:rgba(0,207,255,.04);border:1px solid rgba(0,207,255,.15);padding:20px 24px;}
.q-label{font-size:9px;color:var(--cyan);letter-spacing:3px;text-transform:uppercase;margin-bottom:10px;}
.q-text{font-size:13px;color:#fff;margin-bottom:14px;font-family:var(--display);font-size:12px;letter-spacing:.5px;}
.q-opts{display:flex;flex-direction:column;gap:8px;margin-bottom:14px;}
.q-opt{display:flex;align-items:center;gap:10px;padding:9px 14px;border:1px solid var(--border);background:var(--bg);cursor:pointer;transition:all .2s;font-size:12px;color:var(--dim);}
.q-opt:hover{border-color:rgba(0,207,255,.4);color:var(--text);}
.q-opt input{accent-color:var(--cyan);}
.q-opt.correct{border-color:rgba(0,255,159,.5);background:rgba(0,255,159,.06);color:var(--green);}
.q-opt.wrong{border-color:rgba(255,45,90,.4);background:rgba(255,45,90,.05);color:var(--red);}
.q-submit{font-family:var(--display);font-size:9px;letter-spacing:2px;padding:8px 20px;border:none;cursor:pointer;text-transform:uppercase;transition:all .2s;background:var(--cyan);color:#080b10;clip-path:polygon(6px 0%,100% 0%,calc(100% - 6px) 100%,0% 100%);}
.q-submit:hover{background:#fff;}
.q-submit:disabled{opacity:.4;cursor:not-allowed;}
.q-explanation{font-size:11px;color:var(--dim);padding:10px 14px;border:1px solid var(--border);margin-top:10px;display:none;line-height:1.7;}
.q-explanation.show{display:block;}

/* Seccion examen */
.exam-wrap{border:1px solid rgba(255,215,0,.2);background:rgba(255,215,0,.03);padding:28px;margin-top:8px;animation:fadeUp .7s ease both;}
.exam-title{font-family:var(--title);font-size:36px;color:var(--gold);letter-spacing:2px;margin-bottom:8px;}
.exam-sub{font-size:10px;color:var(--dim);letter-spacing:2px;margin-bottom:20px;}
.exam-rules{display:flex;gap:16px;flex-wrap:wrap;margin-bottom:24px;}
.exam-rule{font-size:10px;color:var(--dim);padding:6px 12px;border:1px solid var(--border);}
.exam-rule strong{color:var(--text);}
.exam-msg{font-size:12px;padding:12px 16px;margin-bottom:16px;text-align:center;border:1px solid;}
.exam-msg.pass{color:var(--green);border-color:rgba(0,255,159,.3);background:rgba(0,255,159,.06);}
.exam-msg.fail{color:var(--red);border-color:rgba(255,45,90,.3);background:rgba(255,45,90,.06);}
.exam-q{border:1px solid var(--border);padding:20px 24px;margin-bottom:12px;background:var(--surface);}
.exam-q-num{font-size:9px;color:var(--dim);letter-spacing:2px;margin-bottom:8px;}
.exam-q-text{font-size:13px;color:#fff;margin-bottom:14px;}
.exam-opts{display:flex;flex-direction:column;gap:8px;}
.exam-opt{display:flex;align-items:center;gap:10px;padding:9px 14px;border:1px solid var(--border);cursor:pointer;font-size:12px;color:var(--dim);transition:all .15s;}
.exam-opt:hover{border-color:rgba(255,215,0,.3);color:var(--text);}
.exam-opt input{accent-color:var(--gold);}
.exam-submit{font-family:var(--display);font-size:11px;letter-spacing:3px;padding:13px 32px;border:none;cursor:pointer;text-transform:uppercase;transition:all .2s;background:var(--gold);color:#080b10;clip-path:polygon(10px 0%,100% 0%,calc(100% - 10px) 100%,0% 100%);margin-top:8px;}
.exam-submit:hover{background:#fff;}
.locked-exam{text-align:center;padding:32px;color:var(--dim);font-size:12px;letter-spacing:1px;}
.locked-exam .lock-icon{font-size:40px;margin-bottom:12px;}

@media(max-width:640px){
  .sec-body{padding:18px 16px;}
  .exam-wrap{padding:18px 16px;}
  .exam-submit{clip-path:none;width:100%;}
}
</style>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="main-wrap">

  <div class="mod-header">
    <div class="mod-circle">
      <?php $r=44; $circ=2*M_PI*$r; $dash=$circ-($circ*$pct/100); $color=$pct>=100?'var(--green)':($pct>0?'var(--yellow)':'var(--dim)'); ?>
      <svg width="100" height="100" viewBox="0 0 100 100">
        <circle cx="50" cy="50" r="<?=$r?>" fill="none" stroke="var(--border)" stroke-width="5"/>
        <circle cx="50" cy="50" r="<?=$r?>" fill="none" stroke="<?=$color?>" stroke-width="5"
          stroke-linecap="round" stroke-dasharray="<?=$circ?>" stroke-dashoffset="<?=$dash?>"
          transform="rotate(-90 50 50)" style="transition:stroke-dashoffset .8s ease"/>
        <text x="50" y="46" font-family="'Orbitron',sans-serif" font-size="14" fill="<?=$color?>" text-anchor="middle" dominant-baseline="middle" id="pct-text"><?=$pct?>%</text>
        <text x="50" y="62" font-family="'Share Tech Mono',monospace" font-size="8" fill="var(--dim)" text-anchor="middle">theory</text>
      </svg>
    </div>
    <div class="mod-meta">
      <a class="back-link" href="academy.php">← Back to Academy</a>
      <div class="mod-number">Module <?= $modRow['position'] ?> / 7 — Offensive Security</div>
      <div class="mod-title"><?= htmlspecialchars($modRow['title']) ?></div>
      <div class="mod-desc-text"><?= htmlspecialchars($modRow['description']) ?></div>
      <div class="mod-badges">
        <?php if($theoryComplete): ?>
          <span class="mbadge done">✓ Theory complete +<?= $modRow['points_theory'] ?> pts</span>
        <?php else: ?>
          <span class="mbadge locked"><?= $pct ?>% theory</span>
        <?php endif; ?>
        <?php if($examPassed): ?>
          <span class="mbadge exam-ok">✓ Exam passed +<?= $modRow['points_exam'] ?> pts</span>
        <?php elseif($theoryComplete): ?>
          <span class="mbadge locked">Exam unlocked</span>
        <?php else: ?>
          <span class="mbadge locked">Exam locked</span>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="prog-bar-wrap"><div class="prog-bar-fill" id="progbar" style="width:<?=$pct?>%"></div></div>

  <div class="sections-wrap" id="sections-wrap">
  <?php foreach($sections as $sec):
    $isDone = in_array($sec['id'], $doneSections);
  ?>
    <?php if($sec['type'] === 'text'): ?>
      <div class="sec-item <?= $isDone?'done-sec':'' ?>" id="sec-<?= $sec['id'] ?>">
        <div class="sec-body"><?= $sec['content'] ?></div>
        <div class="sec-mark">
          <button class="mark-btn <?= $isDone?'marked':'' ?>" onclick="markSection(<?= $sec['id'] ?>, this)" <?= $isDone?'disabled':'' ?>>
            <?= $isDone ? '✓ Read' : 'Mark as read' ?>
          </button>
        </div>
      </div>

    <?php else: // Preguntaa ?>
      <div class="sec-item question-block <?= $isDone?'done-sec':'' ?>" id="sec-<?= $sec['id'] ?>">
        <div class="q-label">// Knowledge Check</div>
        <div class="q-text"><?= htmlspecialchars($sec['content']) ?></div>
        <div class="q-opts" id="qopts-<?= $sec['id'] ?>">
          <?php foreach(['a'=>$sec['option_a'],'b'=>$sec['option_b'],'c'=>$sec['option_c'],'d'=>$sec['option_d']] as $k=>$v): ?>
            <label class="q-opt" id="qopt-<?=$sec['id']?>-<?=$k?>">
              <input type="radio" name="q<?=$sec['id']?>" value="<?=$k?>" <?=$isDone?'disabled':''?>/><?=$k?>. <?=htmlspecialchars($v)?>
            </label>
          <?php endforeach; ?>
        </div>
        <button class="q-submit" onclick="submitQuestion(<?=$sec['id']?>,'<?=$sec['correct_opt']?>',this)" <?=$isDone?'disabled':''?>>
          <?=$isDone?'✓ Answered':'Check answer'?>
        </button>
        <div class="q-explanation <?=$isDone?'show':''?>" id="qexp-<?=$sec['id']?>"><?=htmlspecialchars($sec['explanation']??'')?></div>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>
  </div>

  <!-- Examen -->
  <div class="exam-wrap">
    <div class="exam-title">MODULE EXAM</div>
    <div class="exam-sub">// 15 questions · Pass 12/15 · 1 attempt per day · <?= $modRow['points_exam'] ?> pts</div>

    <?php if($examMsg): $isPass=str_starts_with($examMsg,'✓'); ?>
      <div class="exam-msg <?=$isPass?'pass':'fail'?>"><?=htmlspecialchars($examMsg)?></div>
    <?php endif; ?>

    <?php if($examPassed): ?>
      <div class="locked-exam"><div class="lock-icon">🏆</div>You have passed this exam. Well done!</div>

    <?php elseif(!$theoryComplete): ?>
      <div class="locked-exam">
        <div class="lock-icon">🔒</div>
        Complete 100% of the theory above to unlock the exam.
      </div>

    <?php elseif($lastAttemptToday && !$examMsg): ?>
      <div class="locked-exam">
        <div class="lock-icon">⏳</div>
        You have already attempted this exam today. Come back tomorrow.
      </div>

    <?php elseif($canTakeExam && $examQuestions): ?>
      <div class="exam-rules">
        <div class="exam-rule">Questions: <strong>15</strong></div>
        <div class="exam-rule">Pass mark: <strong>12 / 15</strong></div>
        <div class="exam-rule">Attempts: <strong>1 per day</strong></div>
        <div class="exam-rule">Reward: <strong>+<?=$modRow['points_exam']?> pts</strong></div>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="submit_exam"/>
        <?php foreach($examQuestions as $qi => $eq): ?>
          <div class="exam-q">
            <div class="exam-q-num">Question <?=$qi+1?> / 15</div>
            <div class="exam-q-text"><?=htmlspecialchars($eq['question'])?></div>
            <div class="exam-opts">
              <?php foreach(['a'=>$eq['option_a'],'b'=>$eq['option_b'],'c'=>$eq['option_c'],'d'=>$eq['option_d']] as $k=>$v): ?>
                <label class="exam-opt">
                  <input type="radio" name="q_<?=$eq['id']?>" value="<?=$k?>" required/>
                  <?=$k?>. <?=htmlspecialchars($v)?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
        <button type="submit" class="exam-submit">Submit Exam</button>
      </form>
    <?php endif; ?>
  </div>

</div>

<script>
const TOTAL = <?= $totalSections ?>;
const MOD_ID = <?= $modId ?>;

function markSection(secId, btn) {
  btn.disabled = true;
  fetch('academy_ajax.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({action:'mark_section', section_id: secId, module_id: MOD_ID})
  }).then(r=>r.json()).then(d=>{
    if(d.ok){
      btn.textContent = '✓ Read';
      btn.classList.add('marked');
      document.getElementById('sec-'+secId).classList.add('done-sec');
      document.getElementById('progbar').style.width = d.pct+'%';
      document.getElementById('pct-text').textContent = d.pct+'%';
      if(d.completed) {
        setTimeout(()=>{ location.reload(); }, 600);
      }
    }
  });
}

function submitQuestion(secId, correct, btn) {
  const radios = document.querySelectorAll(`input[name="q${secId}"]`);
  let selected = null;
  radios.forEach(r => { if(r.checked) selected = r.value; });
  if(!selected) return;

  btn.disabled = true;
  radios.forEach(r => r.disabled = true);

  document.querySelectorAll(`#qopts-${secId} .q-opt`).forEach(opt => {
    const v = opt.querySelector('input').value;
    if(v === correct) opt.classList.add('correct');
    else if(v === selected && selected !== correct) opt.classList.add('wrong');
  });

  const exp = document.getElementById('qexp-'+secId);
  if(exp) exp.classList.add('show');

  btn.textContent = '✓ Answered';

  // Macar como hecho
  fetch('academy_ajax.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({action:'mark_section', section_id: secId, module_id: MOD_ID})
  }).then(r=>r.json()).then(d=>{
    if(d.ok){
      document.getElementById('sec-'+secId).classList.add('done-sec');
      document.getElementById('progbar').style.width = d.pct+'%';
      document.getElementById('pct-text').textContent = d.pct+'%';
      if(d.completed) setTimeout(()=>{ location.reload(); }, 1200);
    }
  });
}
</script>
</body>
</html>
