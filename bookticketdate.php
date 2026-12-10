<?php
require 'config.php';

/* ---------- settings (change these to fit the zoo) ---------- */
$MAX_DAYS_AHEAD  = 90;   // how far ahead visitors may book
$CLOSED_WEEKDAYS = [];   // days the zoo is closed: 1=Mon ... 7=Sun, e.g. [1] = closed every Monday
/* ------------------------------------------------------------ */

$today   = new DateTimeImmutable('today');
$maxDate = $today->modify("+$MAX_DAYS_AHEAD days");

function is_bookable(DateTimeImmutable $d, DateTimeImmutable $today, DateTimeImmutable $maxDate, array $closed) {
    return $d >= $today && $d <= $maxDate && !in_array((int)$d->format('N'), $closed, true);
}

/* ---------- handle a date being chosen ---------- */
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $picked = DateTimeImmutable::createFromFormat('!Y-m-d', $_POST['date'] ?? '');
    if (!csrf_check()) {
        $error = 'Invalid session. Please refresh and try again.';
    } elseif (!$picked || $picked->format('Y-m-d') !== ($_POST['date'] ?? '') ||
              !is_bookable($picked, $today, $maxDate, $CLOSED_WEEKDAYS)) {
        $error = 'Please choose a valid visit date.';
    } else {
        $_SESSION['visit_date'] = $picked->format('Y-m-d');
        header('Location: tickets.php');   // next step (to be built)
        exit;
    }
}

/* ---------- month being shown ---------- */
$minMonth = $today->modify('first day of this month');
$maxMonth = $maxDate->modify('first day of this month');

$m = $_GET['m'] ?? $today->format('Y-m');
$first = preg_match('/^\d{4}-\d{2}$/', $m) ? DateTimeImmutable::createFromFormat('!Y-m-d', $m . '-01') : false;
if (!$first)               $first = $minMonth;
if ($first < $minMonth)    $first = $minMonth;
if ($first > $maxMonth)    $first = $maxMonth;

$hasPrev = $first > $minMonth;
$hasNext = $first < $maxMonth;
$prevM   = $first->modify('-1 month')->format('Y-m');
$nextM   = $first->modify('+1 month')->format('Y-m');

$offset = (int)$first->format('N') - 1;                  // Monday-first grid
$weeks  = (int)ceil(($offset + (int)$first->format('t')) / 7);
$start  = $first->modify("-$offset days");

$selected = $_SESSION['visit_date'] ?? null;
$step = 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Book a Ticket | Jasin Mini Zoo</title>
<link rel="stylesheet" href="bookingdate.css">
</head>
<body class="bk-page">
<?php include 'partials_bookingheader.php'; ?>

<main class="bk-main">
  <h1 class="bk-title">BOOK A TICKET</h1>
  <h2 class="bk-sub">CHOOSE VISIT DATE</h2>

  <?php if ($error): ?><div class="bk-error"><?= e($error) ?></div><?php endif; ?>

  <form method="post" action="book_ticket.php?m=<?= e($first->format('Y-m')) ?>" class="calendar">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <div class="cal-head">
      <?php if ($hasPrev): ?><a class="arrow" href="?m=<?= e($prevM) ?>" aria-label="Previous month">◀</a>
      <?php else: ?><span class="arrow off">◀</span><?php endif; ?>

      <div class="cal-month"><?= e($first->format('F')) ?> <i><?= e($first->format('Y')) ?></i></div>

      <?php if ($hasNext): ?><a class="arrow" href="?m=<?= e($nextM) ?>" aria-label="Next month">▶</a>
      <?php else: ?><span class="arrow off">▶</span><?php endif; ?>
    </div>

    <div class="cal-grid">
      <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $dn): ?>
        <div class="dow"><?= $dn ?></div>
      <?php endforeach; ?>

      <?php for ($i = 0; $i < $weeks * 7; $i++):
        $cell    = $start->modify("+$i days");
        $inMonth = $cell->format('Y-m') === $first->format('Y-m');
        $ok      = $inMonth && is_bookable($cell, $today, $maxDate, $CLOSED_WEEKDAYS);
        $val     = $cell->format('Y-m-d');
      ?>
        <?php if ($ok): ?>
          <button type="submit" name="date" value="<?= e($val) ?>"
                  class="day ok<?= $val === $selected ? ' sel' : '' ?><?= $cell == $today ? ' today' : '' ?>">
            <?= (int)$cell->format('j') ?>
          </button>
        <?php else: ?>
          <span class="day off"><?= (int)$cell->format('j') ?></span>
        <?php endif; ?>
      <?php endfor; ?>
    </div>
  </form>
</main>
</body>
</html>