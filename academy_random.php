<?php
require_once 'lang.php';
require_once 'auth.php';
require_once 'db.php';
$page = 'academy';
requireLogin();

$pdo    = getDB();
$userId = currentUser()['id'];
$branch = in_array($_GET['branch'] ?? '', ['offensive','defensive']) ? $_GET['branch'] : 'offensive';

$branchLabel = $branch === 'offensive' ? '⚔️ Offensive' : '🛡️ Defensive';
$branchColor = $branch === 'offensive' ? 'var(--red)' : 'var(--cyan)';

$result  = null;
$correct = 0;
$total   = 15;
$questions = [];

// Cargar preguntas aleatorias de la batería
$qStmt = $pdo->prepare("SELECT * FROM academy_random_questions WHERE branch=? ORDER BY RAND() LIMIT 15");
$qStmt->execute([$branch]);
$questions = $qStmt->fetchAll();

// evaluar respuestas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_random') {
    // Extraer los IDs de las preguntas enviadas desde los nombres de campo 
    $qKeys = array_filter(array_keys($_POST), fn($k) => str_starts_with($k, 'q_'));
    $ids   = array_values(array_map(fn($k) => (int)substr($k, 2), $qKeys));

    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $qFetch = $pdo->prepare("SELECT * FROM academy_random_questions WHERE id IN ($placeholders)");
        $qFetch->execute($ids);
        $submittedQs = $qFetch->fetchAll();

        $correct = 0;
        foreach ($submittedQs as $q) {
            if (($_POST['q_' . $q['id']] ?? '') === $q['correct_opt']) {
                $correct++;
            }
        }

        $total = count($submittedQs);
        $pct   = $total > 0 ? round($correct / $total * 100) : 0;
        $pass  = $correct >= round($total * 0.6); // CAcula el 60% para pasar el random
        $pts   = $pass ? 50 : 0;

        if ($pts > 0) {
            $pdo->prepare("UPDATE users SET total_score = total_score + ? WHERE id=?")
                ->execute([$pts, $userId]);
        }

        $pdo->prepare("INSERT INTO academy_random_attempts (user_id, branch, score, total, points_awarded) VALUES (?,?,?,?,?)")
            ->execute([$userId, $branch, $correct, $total, $pts]);

        $result = [
            'correct'  => $correct,
            'total'    => $total,
            'pct'      => $pct,
            'pass'     => $pass,
            'pts'      => $pts,
            'answers'  => $_POST,
            'questions'=> $submittedQs,
        ];

        // Recargar preguntas nuevas para el siguiente intento
        $qStmt = $pdo->prepare("SELECT * FROM academy_random_questions WHERE branch=? ORDER BY RAND() LIMIT 15");
        $qStmt->execute([$branch]);
        $questions = $qStmt->fetchAll();
    }
}

// Historial de intentos del usuario
$histStmt = $pdo->prepare("SELECT score, total, points_awarded, attempted_at FROM academy_random_attempts WHERE user_id=? AND branch=? ORDER BY attempted_at DESC LIMIT 10");
$histStmt->execute([$userId, $branch]);
$history = $histStmt->fetchAll();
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
<title>ELITE HACK</title>
<link rel="stylesheet" href="style.css"/>
<style>
@keyframes fadeUp{from{opacity:0;transform:translateY(16px);}to{opacity:1;transform:translateY(0);}}
main{position:relative;z-index:1;}
.page-header{margin-bottom:32px;animation:fadeUp .6s ease both;}
.back-link{font-size:10px;color:var(--dim);text-decoration:none;letter-spacing:2px;display:inline-flex;align-items:center;gap:6px;margin-bottom:12px;transition:color .2s;}
.back-link:hover{color:var(--green);}

.rand-layout{display:grid;grid-template-columns:1fr 280px;gap:24px;align-items:start;}

.result-banner{padding:24px 28px;margin-bottom:24px;border:1px solid;text-align:center;animation:fadeUp .4s ease both;}
.result-banner.pass{border-color:rgba(0,255,159,.3);background:rgba(0,255,159,.05);}
.result-banner.fail{border-color:rgba(255,45,90,.3);background:rgba(255,45,90,.05);}
.result-score{font-family:var(--title);font-size:56px;line-height:1;}
.result-banner.pass .result-score{color:var(--green);}
.result-banner.fail .result-score{color:var(--red);}
.result-label{font-size:12px;color:var(--dim);letter-spacing:2px;margin-top:4px;}
.result-pts{font-family:var(--display);font-size:13px;margin-top:10px;}
.result-banner.pass .result-pts{color:var(--green);}
.result-banner.fail .result-pts{color:var(--dim);}

/* Preguntas */
.rand-q{border:1px solid var(--border);padding:20px 24px;margin-bottom:12px;background:var(--surface);animation:fadeUp .5s ease both;}
.rand-q-num{font-size:9px;color:var(--dim);letter-spacing:2px;margin-bottom:8px;}
.rand-q-text{font-size:13px;color:#fff;margin-bottom:14px;}
.rand-opts{display:flex;flex-direction:column;gap:7px;}
.rand-opt{display:flex;align-items:center;gap:10px;padding:9px 13px;border:1px solid var(--border);cursor:pointer;font-size:12px;color:var(--dim);transition:all .15s;}
.rand-opt:hover{border-color:rgba(255,45,90,.3);color:var(--text);}
.rand-opt input{accent-color:<?=$branchColor?>;}
.rand-opt.correct{border-color:rgba(0,255,159,.4);background:rgba(0,255,159,.06);color:var(--green);}
.rand-opt.wrong{border-color:rgba(255,45,90,.3);background:rgba(255,45,90,.05);color:var(--red);}
.rand-opt.neutral{opacity:.6;}

.submit-wrap{text-align:center;margin-top:16px;}
.rand-submit{font-family:var(--display);font-size:11px;letter-spacing:3px;padding:13px 36px;border:none;cursor:pointer;text-transform:uppercase;transition:all .2s;color:#080b10;clip-path:polygon(10px 0%,100% 0%,calc(100% - 10px) 100%,0% 100%);}
.rand-submit:hover{background:#fff!important;}

/* La barra del lao */
.sidebar-card{border:1px solid var(--border);background:var(--surface);padding:22px;margin-bottom:16px;animation:fadeUp .7s ease both;}
.sidebar-title{font-family:var(--display);font-size:10px;letter-spacing:3px;color:var(--dim);text-transform:uppercase;margin-bottom:14px;padding-bottom:8px;border-bottom:1px solid var(--border);}
.info-row{display:flex;justify-content:space-between;font-size:11px;padding:7px 0;border-bottom:1px solid var(--border);}
.info-row:last-child{border-bottom:none;}
.info-row .ik{color:var(--dim);}
.info-row .iv{color:var(--text);font-family:var(--display);font-size:10px;}

.hist-item{display:flex;justify-content:space-between;align-items:center;font-size:10px;padding:6px 0;border-bottom:1px solid var(--border);}
.hist-item:last-child{border-bottom:none;}
.hist-score{font-family:var(--display);}
.hist-score.pass{color:var(--green);}
.hist-score.fail{color:var(--red);}
.hist-date{color:var(--dim);}
.hist-pts{color:var(--gold);}

@media(max-width:768px){
  .rand-layout{grid-template-columns:1fr;}
  .rand-submit{clip-path:none;width:100%;}
}
</style>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="main-wrap">
  <div class="page-header">
    <a class="back-link" href="academy.php">← Back to Academy</a>
    <div class="page-sub">// Random Challenge Test</div>
    <h1 class="page-title" style="background:linear-gradient(135deg,#fff,<?=$branchColor?>);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
      <?= strtoupper($branch) ?> TEST
    </h1>
  </div>

  <!-- Banner con resultados -->
  <?php if($result): ?>
    <div class="result-banner <?= $result['pass']?'pass':'fail' ?>">
      <div class="result-score"><?= $result['correct'] ?> / <?= $result['total'] ?></div>
      <div class="result-label"><?= $result['pass'] ? '✓ PASSED' : '✗ FAILED' ?> — <?= $result['pct'] ?>% correct</div>
      <div class="result-pts"><?= $result['pts'] > 0 ? '+' . $result['pts'] . ' pts awarded!' : 'Need 60%+ to earn points.' ?></div>
    </div>
  <?php endif; ?>

  <div class="rand-layout">
    <!-- Preguntas -->
    <div>
      <?php if(empty($questions)): ?>
        <p style="color:var(--dim);font-size:12px;">No questions available for this branch yet.</p>
      <?php else: ?>
      <form method="POST">
        <input type="hidden" name="action" value="submit_random"/>
        <?php foreach($questions as $qi => $q): ?>
          <div class="rand-q" style="animation-delay:<?= $qi*.04 ?>s">
            <div class="rand-q-num">Question <?= $qi+1 ?> / <?= count($questions) ?></div>
            <div class="rand-q-text"><?= htmlspecialchars($q['question']) ?></div>
            <div class="rand-opts">
              <?php foreach(['a'=>$q['option_a'],'b'=>$q['option_b'],'c'=>$q['option_c'],'d'=>$q['option_d']] as $k=>$v):
                $cls = '';
                if($result) {
                  $userAns = $result['answers']['q_'.$q['id']] ?? '';
                  if($k === $q['correct_opt']) $cls = 'correct';
                  elseif($k === $userAns && $userAns !== $q['correct_opt']) $cls = 'wrong';
                  else $cls = 'neutral';
                }
              ?>
                <label class="rand-opt <?= $cls ?>">
                  <input type="radio" name="q_<?= $q['id'] ?>" value="<?= $k ?>" <?= $result?'disabled':'' ?> required/>
                  <?= $k ?>. <?= htmlspecialchars($v) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
        <?php if(!$result): ?>
          <div class="submit-wrap">
            <button type="submit" class="rand-submit" style="background:<?=$branchColor?>">
              Submit Test
            </button>
          </div>
        <?php else: ?>
          <div class="submit-wrap" style="margin-top:24px;">
            <a href="academy_random.php?branch=<?=$branch?>" style="font-family:var(--display);font-size:11px;letter-spacing:3px;padding:13px 32px;background:transparent;color:<?=$branchColor?>;border:1px solid <?=$branchColor?>;text-decoration:none;display:inline-block;clip-path:polygon(10px 0%,100% 0%,calc(100% - 10px) 100%,0% 100%);">
              Try Again →
            </a>
          </div>
        <?php endif; ?>
      </form>
      <?php endif; ?>
    </div>

    <!-- BArra del lao -->
    <div>
      <div class="sidebar-card">
        <div class="sidebar-title">Test Info</div>
        <div class="info-row"><span class="ik">Questions</span><span class="iv">15</span></div>
        <div class="info-row"><span class="ik">Pass mark</span><span class="iv">60% (9+)</span></div>
        <div class="info-row"><span class="ik">Attempts</span><span class="iv">Unlimited</span></div>
        <div class="info-row"><span class="ik">Reward</span><span class="iv" style="color:var(--gold)">+50 pts</span></div>
        <div class="info-row"><span class="ik">Questions pool</span><span class="iv"><?= $pdo->query("SELECT COUNT(*) FROM academy_random_questions WHERE branch='$branch'")->fetchColumn() ?></span></div>
      </div>

      <?php if($history): ?>
      <div class="sidebar-card">
        <div class="sidebar-title">Your History</div>
        <?php foreach($history as $h): $hp = $h['score'] >= round($h['total']*.6); ?>
          <div class="hist-item">
            <span class="hist-score <?= $hp?'pass':'fail' ?>"><?= $h['score'] ?>/<?= $h['total'] ?></span>
            <?php if($h['points_awarded']>0): ?><span class="hist-pts">+<?=$h['points_awarded']?> pts</span><?php endif; ?>
            <span class="hist-date"><?= date('d/m', strtotime($h['attempted_at'])) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>