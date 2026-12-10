<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['visit_date'])) {
    $d = DateTime::createFromFormat('Y-m-d', $_POST['visit_date']);
    if ($d && $d->format('Y-m-d') === $_POST['visit_date']) {
        $_SESSION['visit_date'] = $_POST['visit_date'];
        header('Location: tickets.php');
        exit;
    }
}

$selectedDate = $_GET['date'] ?? ($_SESSION['visit_date'] ?? date('Y-m-d'));
$year         = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y', strtotime($selectedDate));
$month        = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m', strtotime($selectedDate));

if ($month < 1) { $month = 12; $year--; }
if ($month > 12) { $month = 1; $year++; }

$firstDayTs   = mktime(0, 0, 0, $month, 1, $year);
$monthName    = date('F', $firstDayTs);
$daysInMonth  = (int)date('t', $firstDayTs);
$startWeekday = (int)date('N', $firstDayTs);

$prevMonth = $month - 1; $prevYear = $year;
if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }
$nextMonth = $month + 1; $nextYear = $year;
if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }

$initialDisplayDate = strtoupper(date('d F Y', strtotime($selectedDate)));
$initialDisplayDay  = date('l', strtotime($selectedDate));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Book a Ticket - Jasin Mini Zoo</title>
    <style>
        .date-layout {
            display: grid;
            grid-template-columns: 360px 320px;
            justify-content: center;
            align-items: start;
            gap: 28px;
            margin-top: 10px;
        }
        .calendar-card {
            background: #fff;
            padding: 24px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
        }
        .cal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
            font-size: 17px;
        }
        .cal-header a {
            text-decoration: none;
            color: #111;
            font-size: 18px;
            padding: 4px 10px;
            border-radius: 4px;
        }
        .cal-header a:hover { background: #f1f5f9; }
        .cal-header span em { font-style: italic; color: #777; }
        .cal-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            text-align: center;
            gap: 6px;
        }
        .cal-day-name {
            font-size: 11px;
            color: #999;
            padding-bottom: 8px;
        }
        .cal-cell {
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            border: none;
            background: transparent;
            cursor: pointer;
            border-radius: 4px;
            transition: background 0.12s;
        }
        .cal-cell.muted { color: #ccc; cursor: default; }
        .cal-cell.active-day:hover { background: #e8f2fe; }
        .cal-cell.selected {
            background: #0a74da;
            color: #fff;
            font-weight: 700;
        }

        /* Right Summary & Confirm Card */
        .summary-panel {
            background: #fff;
            padding: 24px 26px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
            border-top: 5px solid #45aca3;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 295px;
        }
        .summary-label {
            font-family: 'Oswald', sans-serif;
            font-size: 14px;
            letter-spacing: 0.8px;
            color: #6b7280;
            margin-bottom: 10px;
        }
        .selected-date-box {
            background: #f0fdf4;
            border: 1.5px solid #88d476;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 16px;
        }
        .selected-date-text {
            font-family: 'Oswald', sans-serif;
            font-size: 26px;
            color: #1f2937;
            letter-spacing: 0.5px;
            line-height: 1.2;
        }
        .selected-day-text {
            font-size: 14px;
            font-weight: 600;
            color: #45aca3;
            margin-top: 4px;
        }
        .visit-info {
            font-size: 13px;
            color: #555;
            line-height: 1.6;
            margin-bottom: 20px;
            padding-top: 10px;
            border-top: 1px dashed #d1d5db;
        }
        .btn-confirm-date {
            display: block;
            width: 100%;
            background: #5a827a;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 13px 18px;
            font-family: 'Oswald', sans-serif;
            font-size: 17px;
            letter-spacing: 0.8px;
            cursor: pointer;
            text-align: center;
            transition: background 0.15s;
        }
        .btn-confirm-date:hover {
            background: #486b64;
        }

        @media (max-width: 740px) {
            .date-layout {
                grid-template-columns: 1fr;
                max-width: 380px;
                margin: 10px auto 0;
            }
            .summary-panel { min-height: auto; }
        }
    </style>
</head>
<body>
<?php renderTopBar(); ?>
<div class="container">
    <?php renderStepper('DATE'); ?>
    <h1 class="page-title">BOOK A TICKET</h1>
    <p class="page-subtitle">CHOOSE VISIT DATE</p>

    <form method="POST" action="book_ticket.php" id="dateForm" class="date-layout">
        <input type="hidden" name="visit_date" id="visitDateInput" value="<?= htmlspecialchars($selectedDate) ?>">

        <!-- Left Calendar Card -->
        <div class="calendar-card">
            <div class="cal-header">
                <a href="?year=<?= $prevYear ?>&month=<?= $prevMonth ?>&date=<?= urlencode($selectedDate) ?>" id="prevMonthLink">&#9664;</a>
                <span><strong><?= $monthName ?></strong> <em><?= $year ?></em></span>
                <a href="?year=<?= $nextYear ?>&month=<?= $nextMonth ?>&date=<?= urlencode($selectedDate) ?>" id="nextMonthLink">&#9654;</a>
            </div>

            <div class="cal-grid">
                <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d): ?>
                    <div class="cal-day-name"><?= $d ?></div>
                <?php endforeach; ?>

                <?php
                $prevDays = (int)date('t', mktime(0, 0, 0, $prevMonth, 1, $prevYear));
                for ($i = $startWeekday - 1; $i > 0; $i--) {
                    echo '<div class="cal-cell muted">' . ($prevDays - $i + 1) . '</div>';
                }
                for ($day = 1; $day <= $daysInMonth; $day++) {
                    $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
                    $selClass = ($dateStr === $selectedDate) ? 'selected' : '';
                    echo "<button type=\"button\" class=\"cal-cell active-day $selClass\" data-date=\"$dateStr\" onclick=\"selectDate(this, '$dateStr')\">$day</button>";
                }
                $totalCells = ($startWeekday - 1) + $daysInMonth;
                $remaining  = (7 - ($totalCells % 7)) % 7;
                for ($n = 1; $n <= $remaining; $n++) {
                    echo "<div class=\"cal-cell muted\">$n</div>";
                }
                ?>
            </div>
        </div>

        <!-- Right Selected Date & Confirm Panel -->
        <div class="summary-panel">
            <div>
                <div class="summary-label">SELECTED VISIT DATE</div>
                <div class="selected-date-box">
                    <div class="selected-date-text" id="displayDateText"><?= htmlspecialchars($initialDisplayDate) ?></div>
                    <div class="selected-day-text" id="displayDayText"><?= htmlspecialchars($initialDisplayDay) ?></div>
                </div>
                <div class="visit-info">
                    <strong>Opening Hours:</strong> 9:00 AM – 6:00 PM<br>
                    <strong>Location:</strong> Jasin Mini Zoo, Melaka
                </div>
            </div>

            <button type="submit" class="btn-confirm-date">CONFIRM DATE &rarr;</button>
        </div>
    </form>
</div>

<script>
const monthsFull = [
    'JANUARY', 'FEBRUARY', 'MARCH', 'APRIL', 'MAY', 'JUNE',
    'JULY', 'AUGUST', 'SEPTEMBER', 'OCTOBER', 'NOVEMBER', 'DECEMBER'
];
const daysFull = [
    'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'
];

function selectDate(btn, dateStr) {
    document.getElementById('visitDateInput').value = dateStr;

    document.querySelectorAll('.cal-cell.selected').forEach(el => el.classList.remove('selected'));
    btn.classList.add('selected');

    const [y, m, d] = dateStr.split('-').map(Number);
    const dt = new Date(y, m - 1, d);
    const dayPadded = String(d).padStart(2, '0');

    document.getElementById('displayDateText').textContent = `${dayPadded} ${monthsFull[m - 1]} ${y}`;
    document.getElementById('displayDayText').textContent  = daysFull[dt.getDay()];

    // Preserve chosen date if user switches months before confirming
    ['prevMonthLink', 'nextMonthLink'].forEach(linkId => {
        const link = document.getElementById(linkId);
        const url = new URL(link.href);
        url.searchParams.set('date', dateStr);
        link.href = url.toString();
    });
}
</script>
</body>
</html>