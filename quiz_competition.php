<?php
session_start();

$gameConfig = [
    'title' => 'Purple Arena — Math Set Showdown',
    'maxRounds' => 5,
    'targetSetPoints' => 3,
    'operations' => ['+', '-', '×', '÷'],
    'surnameTeams' => [
        'Pratsk Team!',
        'Valkor Team!',
        'Kovacs Team!',
        'Zedler Team!',
        'Morrow Team!',
        'Lindqvist Team!',
        'Bauer Team!',
        'Novak Team!',
        'Halvorsen Team!',
        'Keller Team!'
    ]
];

if (!isset($_SESSION['match_history'])) {
    $_SESSION['match_history'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    header('Content-Type: application/json; charset=utf-8');

    if ($_GET['action'] === 'save_match') {
        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true);

        if (is_array($data) && isset($data['winner'], $data['botName'])) {
            $record = [
                'winner'   => htmlspecialchars($data['winner'], ENT_QUOTES, 'UTF-8'),
                'botName'  => htmlspecialchars($data['botName'], ENT_QUOTES, 'UTF-8'),
                'userSets' => (int) ($data['userSets'] ?? 0),
                'botSets'  => (int) ($data['botSets'] ?? 0),
                'time'     => date('H:i:s')
            ];

            array_unshift($_SESSION['match_history'], $record);
            $_SESSION['match_history'] = array_slice($_SESSION['match_history'], 0, 5);

            echo json_encode([
                'status'  => 'ok',
                'history' => $_SESSION['match_history']
            ]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid match data']);
        exit;
    }

    if ($_GET['action'] === 'clear_history') {
        $_SESSION['match_history'] = [];
        echo json_encode(['status' => 'ok', 'history' => []]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo htmlspecialchars($gameConfig['title'], ENT_QUOTES, 'UTF-8'); ?></title>
  <style>
    :root {
      --bg-deep: #120624;
      --bg-mid: #240b47;
      --purple-1: #4c1d95;
      --purple-2: #6d28d9;
      --purple-3: #8b5cf6;
      --purple-glow: #c084fc;
      --neon-pink: #e879f9;
      --gold: #facc15;
      --success: #34d399;
      --danger: #fb7185;
      --text: #faf5ff;
      --muted: #d8b4fe;
      --panel: rgba(36, 11, 71, 0.8);
      --border: rgba(192, 132, 252, 0.36);
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
    }

    body {
      min-height: 100vh;
      color: var(--text);
      background:
        radial-gradient(circle at 50% 0%, rgba(168, 85, 247, 0.45), transparent 55%),
        radial-gradient(circle at 15% 85%, rgba(109, 40, 217, 0.4), transparent 50%),
        radial-gradient(circle at 85% 85%, rgba(217, 70, 239, 0.25), transparent 50%),
        linear-gradient(160deg, var(--bg-deep), var(--bg-mid));
      overflow-x: hidden;
      position: relative;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 20px 16px 40px;
    }

    .stage-bg {
      position: fixed;
      inset: 0;
      pointer-events: none;
      z-index: 0;
      overflow: hidden;
    }

    .spotlight {
      position: absolute;
      top: -120px;
      width: 260px;
      height: 120vh;
      background: linear-gradient(180deg, rgba(216, 180, 254, 0.22), rgba(139, 92, 246, 0.04) 65%, transparent);
      transform-origin: top center;
      filter: blur(4px);
    }

    .spotlight.left { left: 12%; transform: rotate(22deg); }
    .spotlight.center { left: 45%; width: 320px; transform: rotate(0deg); }
    .spotlight.right { right: 12%; transform: rotate(-22deg); }

    .stage-grid {
      position: absolute;
      inset: 0;
      background-image:
        linear-gradient(to right, rgba(192, 132, 252, 0.07) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(192, 132, 252, 0.07) 1px, transparent 1px);
      background-size: 48px 48px;
      mask-image: linear-gradient(to bottom, rgba(0,0,0,0.72), rgba(0,0,0,0.15));
    }

    .stage-floor {
      position: absolute;
      bottom: -140px;
      left: 50%;
      transform: translateX(-50%);
      width: 140%;
      height: 300px;
      background: radial-gradient(ellipse at center, rgba(139, 92, 246, 0.42), rgba(18, 6, 36, 0.95) 70%);
      border-top: 2px solid rgba(192, 132, 252, 0.45);
      box-shadow: 0 -10px 50px rgba(168, 85, 247, 0.35);
    }

    .app {
      position: relative;
      z-index: 1;
      width: 100%;
      max-width: 920px;
    }

    header {
      text-align: center;
      margin-bottom: 20px;
    }

    .badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 5px 14px;
      border-radius: 999px;
      background: rgba(139, 92, 246, 0.25);
      border: 1px solid var(--border);
      font-size: 0.78rem;
      letter-spacing: 1.4px;
      text-transform: uppercase;
      color: var(--purple-glow);
      margin-bottom: 8px;
    }

    h1 {
      font-size: clamp(1.7rem, 4vw, 2.5rem);
      font-weight: 800;
      letter-spacing: 0.5px;
      text-shadow: 0 0 24px rgba(192, 132, 252, 0.55);
    }

    .subtitle {
      color: var(--muted);
      font-size: 0.95rem;
      margin-top: 4px;
    }

    .scoreboard {
      display: grid;
      grid-template-columns: 1fr auto 1fr;
      gap: 14px;
      align-items: stretch;
      margin-bottom: 22px;
    }

    .team-card {
      background: var(--panel);
      backdrop-filter: blur(12px);
      border: 1.5px solid var(--border);
      border-radius: 18px;
      padding: 16px 20px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .team-card.scored {
      transform: translateY(-3px) scale(1.015);
      border-color: var(--gold);
      box-shadow: 0 0 28px rgba(250, 204, 21, 0.35);
    }

    .team-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 8px;
      margin-bottom: 8px;
    }

    .team-name {
      font-weight: 700;
      font-size: 1rem;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .set-pill {
      font-size: 0.76rem;
      font-weight: 800;
      padding: 3px 10px;
      border-radius: 999px;
      background: rgba(250, 204, 21, 0.16);
      border: 1px solid rgba(250, 204, 21, 0.45);
      color: var(--gold);
      white-space: nowrap;
    }

    .score-row {
      display: flex;
      align-items: baseline;
      justify-content: space-between;
      gap: 10px;
    }

    .score-val {
      font-size: clamp(2rem, 5vw, 2.7rem);
      font-weight: 900;
      color: #fff;
      text-shadow: 0 0 18px rgba(192, 132, 252, 0.65);
    }

    .score-caption {
      font-size: 0.75rem;
      text-transform: uppercase;
      letter-spacing: 0.8px;
      color: var(--muted);
    }

    .team-status {
      font-size: 0.82rem;
      color: var(--muted);
      min-height: 18px;
      margin-top: 6px;
    }

    .ready-wrap {
      margin-top: 12px;
    }

    .btn-ready {
      width: 100%;
      background: linear-gradient(135deg, #a855f7, #6d28d9);
      color: #fff;
      border: 1.5px solid #e9d5ff;
      border-radius: 12px;
      padding: 10px 16px;
      font-size: 0.95rem;
      font-weight: 900;
      letter-spacing: 1.4px;
      cursor: pointer;
      box-shadow: 0 6px 20px rgba(168, 85, 247, 0.42);
      transition: transform 0.14s ease, box-shadow 0.14s ease, opacity 0.2s ease;
    }

    .btn-ready:hover:not(:disabled) {
      transform: translateY(-1px);
      box-shadow: 0 10px 26px rgba(192, 132, 252, 0.6);
    }

    .btn-ready:disabled {
      opacity: 0.42;
      cursor: not-allowed;
      box-shadow: none;
    }

    .vs-pill {
      align-self: center;
      background: linear-gradient(135deg, var(--purple-2), var(--neon-pink));
      color: #fff;
      font-weight: 900;
      font-size: 1rem;
      padding: 12px 14px;
      border-radius: 14px;
      box-shadow: 0 0 20px rgba(232, 121, 249, 0.45);
      text-align: center;
      min-width: 102px;
    }

    .meta-info {
      display: block;
      font-size: 0.72rem;
      font-weight: 700;
      opacity: 0.95;
      margin-top: 3px;
    }

    .arena {
      background: linear-gradient(180deg, rgba(59, 7, 100, 0.75), rgba(24, 6, 48, 0.9));
      backdrop-filter: blur(14px);
      border: 2px solid rgba(192, 132, 252, 0.45);
      border-radius: 24px;
      padding: 24px 22px;
      box-shadow:
        0 20px 50px rgba(0, 0, 0, 0.5),
        inset 0 1px 0 rgba(255, 255, 255, 0.14);
    }

    .timer-bar-wrap {
      margin-bottom: 18px;
    }

    .timer-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 0.85rem;
      font-weight: 700;
      color: var(--muted);
      margin-bottom: 6px;
    }

    .timer-track {
      width: 100%;
      height: 10px;
      background: rgba(15, 4, 32, 0.85);
      border-radius: 999px;
      overflow: hidden;
      border: 1px solid rgba(192, 132, 252, 0.3);
    }

    .timer-fill {
      height: 100%;
      width: 0%;
      background: linear-gradient(90deg, var(--purple-3), var(--neon-pink), var(--gold));
      transition: width 0.07s linear;
    }

    .slots-row {
      display: grid;
      grid-template-columns: 1fr auto 1fr;
      gap: 14px;
      align-items: center;
      margin-bottom: 22px;
    }

    .num-box {
      background: rgba(15, 4, 32, 0.84);
      border: 2px solid rgba(168, 85, 247, 0.45);
      border-radius: 18px;
      padding: 20px 12px;
      text-align: center;
      box-shadow: inset 0 0 24px rgba(139, 92, 246, 0.25);
    }

    .num-label {
      font-size: 0.75rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      color: var(--muted);
      margin-bottom: 6px;
    }

    .num-display {
      font-size: clamp(2.2rem, 6vw, 3.3rem);
      font-weight: 900;
      color: #fff;
      font-variant-numeric: tabular-nums;
      text-shadow: 0 0 16px rgba(192, 132, 252, 0.5);
    }

    .op-box {
      width: 74px;
      height: 74px;
      border-radius: 20px;
      background: linear-gradient(145deg, var(--purple-1), var(--purple-2));
      border: 2px solid var(--purple-glow);
      display: grid;
      place-items: center;
      font-size: 2.2rem;
      font-weight: 900;
      color: var(--gold);
      box-shadow: 0 0 24px rgba(168, 85, 247, 0.5);
      transition: transform 0.22s ease;
    }

    .op-box.locked {
      transform: scale(1.08);
      box-shadow: 0 0 30px rgba(250, 204, 21, 0.45);
    }

    .choices-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 12px;
      margin-bottom: 18px;
    }

    .choice-btn {
      background: rgba(24, 6, 48, 0.9);
      border: 2px solid rgba(192, 132, 252, 0.42);
      border-radius: 16px;
      padding: 15px 16px;
      color: #fff;
      font-size: 1.3rem;
      font-weight: 800;
      cursor: pointer;
      transition: transform 0.14s ease, border-color 0.16s ease, background 0.16s ease;
    }

    .choice-btn:hover:not(:disabled) {
      transform: translateY(-2px);
      border-color: var(--neon-pink);
      background: rgba(109, 40, 217, 0.45);
    }

    .choice-btn:disabled {
      opacity: 0.45;
      cursor: not-allowed;
    }

    .choice-btn.correct {
      opacity: 1;
      border-color: var(--success);
      background: rgba(52, 211, 153, 0.22);
      color: #a7f3d0;
    }

    .choice-btn.wrong {
      opacity: 1;
      border-color: var(--danger);
      background: rgba(251, 113, 133, 0.2);
      color: #fecdd3;
    }

    .status-banner {
      text-align: center;
      min-height: 30px;
      font-size: 1rem;
      font-weight: 700;
      color: var(--purple-glow);
      margin-bottom: 12px;
    }

    .status-banner.win { color: var(--success); }
    .status-banner.lose { color: var(--danger); }
    .status-banner.info { color: var(--gold); }

    .rule-note {
      text-align: center;
      font-size: 0.84rem;
      color: var(--muted);
      background: rgba(15, 4, 32, 0.55);
      border: 1px solid rgba(192, 132, 252, 0.2);
      border-radius: 12px;
      padding: 10px 14px;
    }

    .footer-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-top: 16px;
      padding: 0 4px;
      font-size: 0.85rem;
      color: var(--muted);
    }

    .btn-reset {
      background: transparent;
      color: var(--muted);
      border: 1px solid rgba(192, 132, 252, 0.35);
      border-radius: 10px;
      padding: 7px 14px;
      font-size: 0.83rem;
      font-weight: 600;
      cursor: pointer;
    }

    .btn-reset:hover {
      color: #fff;
      border-color: var(--purple-glow);
    }

    .history-panel {
      margin-top: 18px;
      background: rgba(24, 6, 48, 0.72);
      border: 1px solid rgba(192, 132, 252, 0.3);
      border-radius: 16px;
      padding: 14px 18px;
    }

    .history-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 10px;
      font-size: 0.85rem;
      font-weight: 700;
      color: var(--purple-glow);
    }

    .history-list {
      list-style: none;
      display: flex;
      flex-direction: column;
      gap: 6px;
      font-size: 0.82rem;
      color: var(--muted);
    }

    .history-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 6px 10px;
      border-radius: 8px;
      background: rgba(15, 4, 32, 0.6);
      border: 1px solid rgba(192, 132, 252, 0.16);
    }

    .confetti-layer {
      position: fixed;
      inset: 0;
      pointer-events: none;
      z-index: 25;
      overflow: hidden;
    }

    .confetti-piece {
      position: absolute;
      top: -16px;
      width: 10px;
      height: 16px;
      border-radius: 2px;
      opacity: 0.9;
      animation: confettiFall linear forwards;
    }

    @keyframes confettiFall {
      0% {
        transform: translateY(-10px) rotate(0deg);
        opacity: 0.95;
      }
      100% {
        transform: translateY(105vh) rotate(620deg);
        opacity: 0;
      }
    }

    .modal-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(12, 4, 24, 0.52);
      backdrop-filter: blur(3px);
      display: none;
      align-items: center;
      justify-content: center;
      padding: 18px;
      z-index: 30;
    }

    .modal-backdrop.open {
      display: flex;
    }

    .modal-window {
      width: 100%;
      max-width: 780px;
      max-height: 86vh;
      overflow-y: auto;
      background: linear-gradient(165deg, rgba(59, 7, 100, 0.96), rgba(23, 5, 45, 0.98));
      border: 2px solid var(--gold);
      border-radius: 22px;
      padding: 24px 22px;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.7), 0 0 36px rgba(192, 132, 252, 0.35);
      text-align: center;
    }

    .winner-tag {
      display: inline-block;
      padding: 4px 12px;
      border-radius: 999px;
      font-size: 0.76rem;
      font-weight: 800;
      letter-spacing: 1.2px;
      text-transform: uppercase;
      background: rgba(250, 204, 21, 0.18);
      border: 1px solid rgba(250, 204, 21, 0.5);
      color: var(--gold);
      margin-bottom: 8px;
    }

    .winner-title {
      font-size: clamp(1.55rem, 4vw, 2.15rem);
      font-weight: 900;
      color: #fff;
      text-shadow: 0 0 22px rgba(250, 204, 21, 0.45);
      margin-bottom: 16px;
    }

    .summary-teams-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 14px;
      margin-bottom: 20px;
      text-align: left;
    }

    .team-summary-panel {
      background: rgba(15, 4, 32, 0.75);
      border: 1px solid rgba(192, 132, 252, 0.35);
      border-radius: 16px;
      padding: 14px 15px;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }

    .summary-header-box {
      padding-bottom: 8px;
      border-bottom: 1px solid rgba(192, 132, 252, 0.22);
    }

    .summary-team {
      font-weight: 800;
      font-size: 1rem;
      color: var(--purple-glow);
      margin-bottom: 4px;
    }

    .summary-line {
      font-size: 0.86rem;
      color: var(--text);
      margin-top: 2px;
    }

    .team-q-list {
      list-style: none;
      max-height: 230px;
      overflow-y: auto;
      display: flex;
      flex-direction: column;
      gap: 7px;
    }

    .team-q-item {
      font-size: 0.82rem;
      line-height: 1.35;
      padding: 8px 10px;
      border-radius: 10px;
      background: rgba(76, 29, 149, 0.35);
      border: 1px solid rgba(192, 132, 252, 0.22);
      color: var(--text);
    }

    .team-q-item.won-item {
      border-color: rgba(52, 211, 153, 0.45);
      background: rgba(16, 185, 129, 0.14);
    }

    .team-q-item.missed-item {
      text-decoration: line-through;
      opacity: 0.58;
      border-color: rgba(251, 113, 133, 0.35);
      background: rgba(159, 18, 57, 0.16);
      color: #fecdd3;
    }

    .solved-empty {
      font-size: 0.84rem;
      color: var(--muted);
      padding: 6px 2px;
    }

    .btn-new-game {
      background: linear-gradient(135deg, #d946ef, #7e22ce);
      color: #fff;
      border: 2px solid #f5d0fe;
      border-radius: 14px;
      padding: 12px 28px;
      font-size: 1.05rem;
      font-weight: 900;
      letter-spacing: 1px;
      cursor: pointer;
      box-shadow: 0 10px 28px rgba(217, 70, 239, 0.45);
      transition: transform 0.14s ease, box-shadow 0.14s ease;
    }

    .btn-new-game:hover {
      transform: translateY(-2px);
      box-shadow: 0 14px 34px rgba(232, 121, 249, 0.65);
    }

    @media (max-width: 680px) {
      .scoreboard {
        grid-template-columns: 1fr;
      }
      .vs-pill {
        width: 100%;
      }
      .slots-row {
        gap: 8px;
      }
      .op-box {
        width: 56px;
        height: 56px;
        font-size: 1.7rem;
      }
      .choices-grid,
      .summary-teams-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
  <div class="stage-bg" aria-hidden="true">
    <div class="spotlight left"></div>
    <div class="spotlight center"></div>
    <div class="spotlight right"></div>
    <div class="stage-grid"></div>
    <div class="stage-floor"></div>
  </div>

  <div class="confetti-layer" id="confettiLayer" aria-hidden="true"></div>

  <div class="app">
    <header>
      <div class="badge">✦ Purple Stage Showdown • PHP Edition ✦</div>
      <h1>Quick Math Arena</h1>
      <p class="subtitle">Press READY once per match, beat the random 1–10s spin, and race to <?php echo (int) $gameConfig['targetSetPoints']; ?> Set Points!</p>
    </header>

    <section class="scoreboard" aria-label="Team Scoreboards">
      <div class="team-card" id="userCard">
        <div>
          <div class="team-top">
            <span class="team-name">🟣 Your Team</span>
            <span class="set-pill" id="userSets">SET PTS: 0 / <?php echo (int) $gameConfig['targetSetPoints']; ?></span>
          </div>
          <div class="score-row">
            <span class="score-val" id="userScore">0</span>
            <span class="score-caption">Current Set Score</span>
          </div>
          <div class="team-status" id="userStatus">Click READY once to start the match</div>
        </div>
        <div class="ready-wrap">
          <button class="btn-ready" id="readyBtn">READY!</button>
        </div>
      </div>

      <div class="vs-pill">
        VS
        <span class="meta-info" id="setLabel">SET 1</span>
        <span class="meta-info" id="roundLabel">ROUND 1 / <?php echo (int) $gameConfig['maxRounds']; ?></span>
      </div>

      <div class="team-card" id="botCard">
        <div>
          <div class="team-top">
            <span class="team-name" id="botTeamName">🤖 <?php echo htmlspecialchars($gameConfig['surnameTeams'][0], ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="set-pill" id="botSets">SET PTS: 0 / <?php echo (int) $gameConfig['targetSetPoints']; ?></span>
          </div>
          <div class="score-row">
            <span class="score-val" id="botScore">0</span>
            <span class="score-caption">Current Set Score</span>
          </div>
          <div class="team-status" id="botStatus">Waiting for READY</div>
        </div>
      </div>
    </section>

    <main class="arena">
      <div class="timer-bar-wrap">
        <div class="timer-header">
          <span id="timerLabel">Spin Timer: Waiting for READY</span>
          <span id="timerCountdown">—</span>
        </div>
        <div class="timer-track">
          <div class="timer-fill" id="timerFill"></div>
        </div>
      </div>

      <div class="slots-row">
        <div class="num-box">
          <div class="num-label">Number 1</div>
          <div class="num-display" id="num1">?</div>
        </div>

        <div class="op-box" id="opBox">?</div>

        <div class="num-box">
          <div class="num-label">Number 2</div>
          <div class="num-display" id="num2">?</div>
        </div>
      </div>

      <div class="choices-grid" id="choicesGrid">
        <button class="choice-btn" disabled>—</button>
        <button class="choice-btn" disabled>—</button>
        <button class="choice-btn" disabled>—</button>
        <button class="choice-btn" disabled>—</button>
      </div>

      <div class="status-banner" id="statusBanner">
        Press READY under Your Team to start the match.
      </div>

      <div class="rule-note">
        <strong>Rules:</strong> Press <strong>READY!</strong> once per match. Each round spins for a <strong>random 1–10s</strong>. Up to <strong><?php echo (int) $gameConfig['maxRounds']; ?> rounds</strong> per set; highest score wins <strong>1 Set Point</strong>. First to <strong><?php echo (int) $gameConfig['targetSetPoints']; ?> Set Points</strong> wins the match!
      </div>
    </main>

    <div class="footer-bar">
      <span>First to <?php echo (int) $gameConfig['targetSetPoints']; ?> Set Points wins • Negative results use their positive absolute value</span>
      <button class="btn-reset" id="resetBtn">Reset Match</button>
    </div>

    <section class="history-panel" aria-label="Session Match History">
      <div class="history-header">
        <span>📜 Recent Matches (PHP Session)</span>
        <button class="btn-reset" id="clearHistoryBtn">Clear History</button>
      </div>
      <ul class="history-list" id="historyList">
        <?php if (empty($_SESSION['match_history'])): ?>
          <li class="history-item">No completed matches in this session yet.</li>
        <?php else: ?>
          <?php foreach ($_SESSION['match_history'] as $item): ?>
            <li class="history-item">
              <span>🏆 <strong><?php echo $item['winner']; ?></strong> (Your Team <?php echo (int) $item['userSets']; ?> - <?php echo (int) $item['botSets']; ?> <?php echo $item['botName']; ?>)</span>
              <span><?php echo $item['time']; ?></span>
            </li>
          <?php endforeach; ?>
        <?php endif; ?>
      </ul>
    </section>
  </div>

  <div class="modal-backdrop" id="summaryModal" role="dialog" aria-modal="true" aria-labelledby="winnerTitle">
    <div class="modal-window">
      <div class="winner-tag">Match Complete • <?php echo (int) $gameConfig['targetSetPoints']; ?> Set Points Reached</div>
      <h2 class="winner-title" id="winnerTitle">Winner Team!</h2>

      <div class="summary-teams-grid">
        <div class="team-summary-panel">
          <div class="summary-header-box">
            <div class="summary-team">🟣 Your Team</div>
            <div class="summary-line" id="modalUserSets">Set Points: 0</div>
            <div class="summary-line" id="modalUserScore">Last Set Score: 0</div>
          </div>
          <ul class="team-q-list" id="userQuestionsList"></ul>
        </div>

        <div class="team-summary-panel">
          <div class="summary-header-box">
            <div class="summary-team" id="modalBotName">🤖 <?php echo htmlspecialchars($gameConfig['surnameTeams'][0], ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="summary-line" id="modalBotSets">Set Points: 0</div>
            <div class="summary-line" id="modalBotScore">Last Set Score: 0</div>
          </div>
          <ul class="team-q-list" id="botQuestionsList"></ul>
        </div>
      </div>

      <button class="btn-new-game" id="newGameBtn">New Game</button>
    </div>
  </div>

  <script>
    const PHP_CONFIG = <?php echo json_encode($gameConfig, JSON_UNESCAPED_UNICODE); ?>;

    const MAX_ROUNDS = PHP_CONFIG.maxRounds;
    const TARGET_SET_POINTS = PHP_CONFIG.targetSetPoints;
    const OPS = PHP_CONFIG.operations;
    const SURNAME_TEAMS = PHP_CONFIG.surnameTeams;

    const readyBtn = document.getElementById("readyBtn");
    const resetBtn = document.getElementById("resetBtn");
    const newGameBtn = document.getElementById("newGameBtn");
    const clearHistoryBtn = document.getElementById("clearHistoryBtn");
    const historyListEl = document.getElementById("historyList");

    const num1El = document.getElementById("num1");
    const num2El = document.getElementById("num2");
    const opBoxEl = document.getElementById("opBox");
    const choicesGrid = document.getElementById("choicesGrid");
    const choiceBtns = Array.from(choicesGrid.querySelectorAll(".choice-btn"));
    const statusBanner = document.getElementById("statusBanner");

    const userScoreEl = document.getElementById("userScore");
    const botScoreEl = document.getElementById("botScore");
    const userSetsEl = document.getElementById("userSets");
    const botSetsEl = document.getElementById("botSets");
    const botTeamNameEl = document.getElementById("botTeamName");
    const userStatusEl = document.getElementById("userStatus");
    const botStatusEl = document.getElementById("botStatus");
    const userCardEl = document.getElementById("userCard");
    const botCardEl = document.getElementById("botCard");
    const setLabelEl = document.getElementById("setLabel");
    const roundLabelEl = document.getElementById("roundLabel");

    const timerLabelEl = document.getElementById("timerLabel");
    const timerCountdownEl = document.getElementById("timerCountdown");
    const timerFillEl = document.getElementById("timerFill");

    const summaryModal = document.getElementById("summaryModal");
    const winnerTitleEl = document.getElementById("winnerTitle");
    const modalUserSetsEl = document.getElementById("modalUserSets");
    const modalUserScoreEl = document.getElementById("modalUserScore");
    const modalBotNameEl = document.getElementById("modalBotName");
    const modalBotSetsEl = document.getElementById("modalBotSets");
    const modalBotScoreEl = document.getElementById("modalBotScore");
    const userQuestionsListEl = document.getElementById("userQuestionsList");
    const botQuestionsListEl = document.getElementById("botQuestionsList");
    const confettiLayerEl = document.getElementById("confettiLayer");

    const state = {
      matchStarted: false,
      matchOver: false,
      phase: "idle",
      setNumber: 1,
      roundNumber: 1,
      questionIndex: 0,
      userScore: 0,
      botScore: 0,
      userSets: 0,
      botSets: 0,
      botName: SURNAME_TEAMS[0],
      a: 0,
      b: 0,
      op: "+",
      exactResult: 0,
      awardPoints: 0,
      questionHistory: [],
      spinInterval: null,
      tickInterval: null,
      spinEndTimeout: null,
      botTimeout: null,
      nextRoundTimeout: null
    };

    function randInt(min, max) {
      return Math.floor(Math.random() * (max - min + 1)) + min;
    }

    function pickSurnameTeam(excludeName) {
      const pool = SURNAME_TEAMS.filter((name) => name !== excludeName);
      return pool[randInt(0, pool.length - 1)];
    }

    function shuffle(arr) {
      const copy = [...arr];
      for (let i = copy.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [copy[i], copy[j]] = [copy[j], copy[i]];
      }
      return copy;
    }

    function setBanner(text, type = "") {
      statusBanner.textContent = text;
      statusBanner.className = "status-banner" + (type ? " " + type : "");
    }

    function highlightTeam(team) {
      userCardEl.classList.remove("scored");
      botCardEl.classList.remove("scored");
      if (team === "user") {
        userCardEl.classList.add("scored");
        setTimeout(() => userCardEl.classList.remove("scored"), 900);
      } else if (team === "bot") {
        botCardEl.classList.add("scored");
        setTimeout(() => botCardEl.classList.remove("scored"), 900);
      }
    }

    function clearAllTimers() {
      clearInterval(state.spinInterval);
      clearInterval(state.tickInterval);
      clearTimeout(state.spinEndTimeout);
      clearTimeout(state.botTimeout);
      clearTimeout(state.nextRoundTimeout);
    }

    function resetChoices(disabled = true, labels = ["—", "—", "—", "—"]) {
      choiceBtns.forEach((btn, idx) => {
        btn.disabled = disabled;
        btn.textContent = labels[idx];
        btn.classList.remove("correct", "wrong");
      });
    }

    function updateScoreboardUI() {
      setLabelEl.textContent = `SET ${state.setNumber}`;
      roundLabelEl.textContent = `ROUND ${state.roundNumber} / ${MAX_ROUNDS}`;
      userScoreEl.textContent = state.userScore;
      botScoreEl.textContent = state.botScore;
      userSetsEl.textContent = `SET PTS: ${state.userSets} / ${TARGET_SET_POINTS}`;
      botSetsEl.textContent = `SET PTS: ${state.botSets} / ${TARGET_SET_POINTS}`;
      botTeamNameEl.textContent = `🤖 ${state.botName}`;
    }

    function renderHistoryList(history) {
      historyListEl.innerHTML = "";
      if (!history || history.length === 0) {
        const li = document.createElement("li");
        li.className = "history-item";
        li.textContent = "No completed matches in this session yet.";
        historyListEl.appendChild(li);
        return;
      }

      history.forEach((item) => {
        const li = document.createElement("li");
        li.className = "history-item";
        li.innerHTML = `<span>🏆 <strong>${item.winner}</strong> (Your Team ${item.userSets} - ${item.botSets} ${item.botName})</span><span>${item.time}</span>`;
        historyListEl.appendChild(li);
      });
    }

    async function saveMatchToPhpSession(winnerName) {
      try {
        const response = await fetch("?action=save_match", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            winner: winnerName,
            botName: state.botName,
            userSets: state.userSets,
            botSets: state.botSets
          })
        });
        const result = await response.json();
        if (result.status === "ok") {
          renderHistoryList(result.history);
        }
      } catch (err) {
        console.error("Failed to save match to PHP session:", err);
      }
    }

    function initMatchLobby() {
      clearAllTimers();
      summaryModal.classList.remove("open");
      confettiLayerEl.innerHTML = "";

      state.matchStarted = false;
      state.matchOver = false;
      state.phase = "idle";
      state.setNumber = 1;
      state.roundNumber = 1;
      state.questionIndex = 0;
      state.userScore = 0;
      state.botScore = 0;
      state.userSets = 0;
      state.botSets = 0;
      state.questionHistory = [];

      updateScoreboardUI();
      readyBtn.disabled = false;
      readyBtn.textContent = "READY!";

      num1El.textContent = "?";
      num2El.textContent = "?";
      opBoxEl.textContent = "?";
      opBoxEl.classList.remove("locked");

      timerLabelEl.textContent = "Spin Timer: Waiting for READY";
      timerCountdownEl.textContent = "—";
      timerFillEl.style.width = "0%";

      resetChoices(true, ["—", "—", "—", "—"]);
      userStatusEl.textContent = "Click READY once to start the match";
      botStatusEl.textContent = "Opponent ready";
      setBanner("Press READY under Your Team to start the match.");
    }

    function calculateExpression(a, b, op) {
      let result = 0;
      if (op === "+") result = a + b;
      else if (op === "-") result = a - b;
      else if (op === "×") result = a * b;
      else if (op === "÷") result = a / b;
      const absPts = Math.abs(Math.round(result));
      return { result, absPts };
    }

    function buildChoices(correctVal) {
      const candidates = new Set([correctVal]);
      const offsets = [-12, -8, -5, -3, -2, -1, 1, 2, 3, 5, 8, 12];

      while (candidates.size < 4) {
        const delta = offsets[randInt(0, offsets.length - 1)];
        const flipSign = Math.random() < 0.25 ? -1 : 1;
        const distractor = (correctVal + delta) * flipSign;
        if (distractor !== correctVal && Number.isFinite(distractor)) {
          candidates.add(distractor);
        }
      }

      return shuffle(Array.from(candidates));
    }

    function startRandomSpinRound() {
      if (state.matchOver) return;
      clearAllTimers();
      state.phase = "spinning";
      updateScoreboardUI();

      const randomSeconds = randInt(1, 10);
      const durationMs = randomSeconds * 1000;

      opBoxEl.classList.remove("locked");
      resetChoices(true, ["?", "?", "?", "?"]);

      timerLabelEl.textContent = `Random Spin (${randomSeconds}s)`;
      timerCountdownEl.textContent = `${randomSeconds.toFixed(1)}s`;
      timerFillEl.style.width = "0%";

      userStatusEl.textContent = `Spinning (${randomSeconds}s)...`;
      botStatusEl.textContent = `${state.botName} watching...`;
      setBanner(`Set ${state.setNumber}, Round ${state.roundNumber} — Spinning for ${randomSeconds} seconds!`);

      state.spinInterval = setInterval(() => {
        num1El.textContent = randInt(-15, 20);
        num2El.textContent = randInt(-15, 20);
        opBoxEl.textContent = OPS[randInt(0, OPS.length - 1)];
      }, 75);

      const startedAt = Date.now();
      state.tickInterval = setInterval(() => {
        const elapsed = Date.now() - startedAt;
        const remaining = Math.max(0, durationMs - elapsed);
        const progressPct = Math.min(100, (elapsed / durationMs) * 100);
        timerFillEl.style.width = `${progressPct}%`;
        timerCountdownEl.textContent = `${(remaining / 1000).toFixed(1)}s`;
      }, 60);

      state.spinEndTimeout = setTimeout(() => {
        lockRoundValues();
      }, durationMs);
    }

    function lockRoundValues() {
      if (state.matchOver) return;
      clearInterval(state.spinInterval);
      clearInterval(state.tickInterval);
      timerFillEl.style.width = "100%";
      timerCountdownEl.textContent = "0.0s";
      timerLabelEl.textContent = "Locked In!";

      const op = OPS[randInt(0, OPS.length - 1)];
      let a = randInt(-12, 18);
      let b = randInt(-12, 18);

      if (op === "÷") {
        const divisor = randInt(2, 9) * (Math.random() < 0.45 ? -1 : 1);
        const quotient = randInt(-8, 8);
        a = divisor * quotient;
        b = divisor;
      } else if (op === "-" && Math.random() < 0.5) {
        a = randInt(-10, 8);
        b = randInt(5, 18);
      }

      const { result, absPts } = calculateExpression(a, b, op);
      state.a = a;
      state.b = b;
      state.op = op;
      state.exactResult = result;
      state.awardPoints = absPts;
      state.phase = "answering";

      num1El.textContent = a;
      num2El.textContent = b;
      opBoxEl.textContent = op;
      opBoxEl.classList.add("locked");

      const options = buildChoices(result);
      choiceBtns.forEach((btn, i) => {
        btn.textContent = options[i];
        btn.disabled = false;
        btn.dataset.value = String(options[i]);
      });

      userStatusEl.textContent = "Solving...";
      botStatusEl.textContent = "Solving...";
      setBanner(`Solve ${a} ${op} ${b} before ${state.botName}!`);

      const botDelay = randInt(1700, 3600);
      state.botTimeout = setTimeout(() => {
        if (state.phase !== "answering" || state.matchOver) return;
        finishRound("bot", result);
      }, botDelay);
    }

    function finishRound(winner, chosenAnswer) {
      if (state.phase !== "answering" || state.matchOver) return;
      clearAllTimers();
      state.phase = "transition";
      state.questionIndex += 1;

      choiceBtns.forEach((btn) => {
        btn.disabled = true;
        const val = Number(btn.dataset.value);
        if (val === state.exactResult) {
          btn.classList.add("correct");
        } else if (winner === "user" && val === chosenAnswer) {
          btn.classList.add("wrong");
        }
      });

      state.questionHistory.push({
        qNum: state.questionIndex,
        expr: `${state.a} ${state.op} ${state.b}`,
        answer: state.exactResult,
        points: state.awardPoints,
        absValue: state.awardPoints,
        winner
      });

      const absNote = state.exactResult < 0
        ? `Result ${state.exactResult}, absolute value ${state.awardPoints} added.`
        : `Result ${state.exactResult}, ${state.awardPoints} points added.`;

      if (winner === "user") {
        state.userScore += state.awardPoints;
        highlightTeam("user");
        userStatusEl.textContent = "Solved first";
        botStatusEl.textContent = "Too slow";
        setBanner(`Your Team solved it first! ${absNote}`, "win");
      } else {
        state.botScore += state.awardPoints;
        highlightTeam("bot");
        botStatusEl.textContent = "Solved first";
        userStatusEl.textContent = "Missed this one";
        setBanner(`${state.botName} solved it first! ${absNote}`, "lose");
      }

      updateScoreboardUI();

      state.nextRoundTimeout = setTimeout(() => {
        if (state.matchOver) return;
        if (state.roundNumber >= MAX_ROUNDS) {
          concludeSet();
        } else {
          state.roundNumber += 1;
          startRandomSpinRound();
        }
      }, 1500);
    }

    function concludeSet() {
      if (state.userScore > state.botScore) {
        state.userSets += 1;
        highlightTeam("user");
        setBanner(`Set ${state.setNumber} complete! Your Team wins 1 Set Point (${state.userScore} vs ${state.botScore}).`, "win");
      } else if (state.botScore > state.userScore) {
        state.botSets += 1;
        highlightTeam("bot");
        setBanner(`Set ${state.setNumber} complete! ${state.botName} wins 1 Set Point (${state.botScore} vs ${state.userScore}).`, "lose");
      } else {
        setBanner(`Set ${state.setNumber} tied (${state.userScore} - ${state.botScore}). No Set Point awarded.`, "info");
      }

      updateScoreboardUI();

      if (state.userSets >= TARGET_SET_POINTS) {
        openMatchSummary("Your Team");
        return;
      }

      if (state.botSets >= TARGET_SET_POINTS) {
        openMatchSummary(state.botName);
        return;
      }

      state.setNumber += 1;
      state.roundNumber = 1;
      state.userScore = 0;
      state.botScore = 0;
      updateScoreboardUI();

      state.nextRoundTimeout = setTimeout(() => {
        if (!state.matchOver) {
          startRandomSpinRound();
        }
      }, 1600);
    }

    function launchSoftConfetti() {
      confettiLayerEl.innerHTML = "";
      const colors = ["#c084fc", "#e879f9", "#facc15", "#a78bfa", "#34d399", "#f472b6"];
      const count = 42;

      for (let i = 0; i < count; i++) {
        const piece = document.createElement("span");
        piece.className = "confetti-piece";
        piece.style.left = `${Math.random() * 100}%`;
        piece.style.backgroundColor = colors[i % colors.length];
        piece.style.width = `${randInt(7, 11)}px`;
        piece.style.height = `${randInt(11, 17)}px`;
        piece.style.animationDuration = `${(Math.random() * 1.8 + 2.2).toFixed(2)}s`;
        piece.style.animationDelay = `${(Math.random() * 0.7).toFixed(2)}s`;
        confettiLayerEl.appendChild(piece);
      }

      setTimeout(() => {
        confettiLayerEl.innerHTML = "";
      }, 4600);
    }

    function renderTeamQuestionList(listEl, teamKey) {
      listEl.innerHTML = "";
      if (state.questionHistory.length === 0) {
        const empty = document.createElement("div");
        empty.className = "solved-empty";
        empty.textContent = "No questions asked.";
        listEl.appendChild(empty);
        return;
      }

      state.questionHistory.forEach((item) => {
        const wonByThisTeam = item.winner === teamKey;
        const li = document.createElement("li");
        li.className = `team-q-item ${wonByThisTeam ? "won-item" : "missed-item"}`;
        const suffix = wonByThisTeam
          ? `Taken ${item.points}, Absolute value ${item.absValue}`
          : `Taken 0, Absolute value ${item.absValue}`;
        li.textContent = `question ${item.qNum} : ${item.expr} = ${item.answer} > ${suffix}`;
        listEl.appendChild(li);
      });
    }

    function openMatchSummary(winnerName) {
      clearAllTimers();
      state.matchOver = true;
      state.phase = "transition";

      winnerTitleEl.textContent = `🏆 ${winnerName} Wins!`;
      modalUserSetsEl.textContent = `Set Points: ${state.userSets} / ${TARGET_SET_POINTS}`;
      modalUserScoreEl.textContent = `Last Set Score: ${state.userScore}`;
      modalBotNameEl.textContent = `🤖 ${state.botName}`;
      modalBotSetsEl.textContent = `Set Points: ${state.botSets} / ${TARGET_SET_POINTS}`;
      modalBotScoreEl.textContent = `Last Set Score: ${state.botScore}`;

      renderTeamQuestionList(userQuestionsListEl, "user");
      renderTeamQuestionList(botQuestionsListEl, "bot");

      launchSoftConfetti();
      summaryModal.classList.add("open");

      saveMatchToPhpSession(winnerName);
    }

    choiceBtns.forEach((btn) => {
      btn.addEventListener("click", () => {
        if (state.phase !== "answering" || state.matchOver) return;
        const picked = Number(btn.dataset.value);

        if (picked === state.exactResult) {
          finishRound("user", picked);
        } else {
          btn.disabled = true;
          btn.classList.add("wrong");
          setBanner(`${picked} is incorrect! Pick another option quickly!`, "info");
        }
      });
    });

    readyBtn.addEventListener("click", () => {
      if (state.matchStarted) return;
      state.matchStarted = true;
      readyBtn.disabled = true;
      state.botName = pickSurnameTeam(state.botName);
      updateScoreboardUI();
      startRandomSpinRound();
    });

    newGameBtn.addEventListener("click", () => {
      initMatchLobby();
    });

    resetBtn.addEventListener("click", () => {
      initMatchLobby();
    });

    clearHistoryBtn.addEventListener("click", async () => {
      try {
        const res = await fetch("?action=clear_history", { method: "POST" });
        const data = await res.json();
        if (data.status === "ok") {
          renderHistoryList([]);
        }
      } catch (err) {
        console.error("Failed to clear history:", err);
      }
    });

    initMatchLobby();
  </script>
</body>
</html>
