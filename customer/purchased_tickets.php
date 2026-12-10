<?php
require_once 'db.php';

$cusId       = $_SESSION['CUS_ID'] ?? $_SESSION['user_id'] ?? null;
$tickets     = [];
$lookupError = '';

// Detect visit-date column in TICKET safely
$visitCol = null;
$colRes = $conn->query('SHOW COLUMNS FROM TICKET');
while ($c = $colRes->fetch_assoc()) {
    if (in_array($c['Field'], ['TIC_VISIT_DATE', 'VISIT_DATE', 'TIC_DATE'], true)) {
        $visitCol = $c['Field'];
        break;
    }
}
$dateSelect = $visitCol ? "t.`$visitCol` AS visit_date" : "p.PAY_DATE AS visit_date";

if ($cusId) {
    // Logged-in customer: show only tickets linked to their account
    $sql = "SELECT t.TIC_ID, t.TYP_ID, $dateSelect,
                   tt.TYP_NAME, tt.TYP_PRICE,
                   p.PAY_ID, p.CUS_ID
            FROM TICKET t
            INNER JOIN PAYMENT p ON t.PAY_ID = p.PAY_ID
            LEFT JOIN TICKET_TYPE tt ON t.TYP_ID = tt.TYP_ID
            WHERE p.CUS_ID = ?
            ORDER BY t.TIC_ID DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $cusId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $tickets[] = $row;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Guest lookup: only show results for the exact ID searched in this request
    $lookupCode = strtoupper(trim($_POST['lookup_code'] ?? ''));

    if ($lookupCode === '') {
        $lookupError = 'Please enter a Ticket ID (e.g. TIC2011) or Payment ID (e.g. PAY001).';
    } else {
        $sql = "SELECT t.TIC_ID, t.TYP_ID, $dateSelect,
                       tt.TYP_NAME, tt.TYP_PRICE,
                       p.PAY_ID, p.CUS_ID
                FROM TICKET t
                INNER JOIN PAYMENT p ON t.PAY_ID = p.PAY_ID
                LEFT JOIN TICKET_TYPE tt ON t.TYP_ID = tt.TYP_ID
                WHERE p.CUS_ID IS NULL
                  AND (UPPER(t.TIC_ID) = ? OR UPPER(p.PAY_ID) = ?)
                ORDER BY t.TIC_ID DESC";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ss', $lookupCode, $lookupCode);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $tickets[] = $row;
        }

        if (empty($tickets)) {
            $lookupError = 'No guest ticket found for that ID. If you purchased while signed in, please sign in.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Purchased Tickets - Jasin Mini Zoo</title>
    <style>
        .tickets-list {
            max-width: 680px;
            margin: 22px auto 0;
        }
        .lookup-card {
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 18px 22px;
            max-width: 680px;
            margin: 18px auto 0;
        }
        .lookup-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .lookup-input {
            flex: 1;
            min-width: 220px;
            padding: 10px 12px;
            border: 1px solid #94a3b8;
            border-radius: 6px;
            font-size: 14px;
        }
        .lookup-btn {
            background: #5a827a;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 10px 20px;
            font-family: 'Oswald', sans-serif;
            font-size: 14px;
            letter-spacing: 0.5px;
            cursor: pointer;
        }
        .ticket-card {
            background: #fff;
            border: 1px solid #888;
            border-radius: 10px;
            padding: 18px 24px;
            margin-bottom: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }
        .ticket-left h3 {
            font-size: 19px;
            font-weight: 700;
            color: #111;
            margin-bottom: 8px;
        }
        .ticket-meta {
            font-size: 13px;
            color: #222;
            line-height: 1.7;
        }
        .ticket-meta span {
            margin-right: 16px;
        }
        .ticket-right {
            text-align: right;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 10px;
        }
        .ticket-price {
            font-size: 14px;
            font-weight: 700;
            color: #111;
        }
        .btn-view-qr {
            display: inline-block;
            background: #45aca3;
            color: #fff;
            text-decoration: none;
            font-family: 'Oswald', sans-serif;
            font-size: 13px;
            letter-spacing: 0.5px;
            padding: 8px 18px;
            border-radius: 4px;
            transition: opacity 0.15s;
        }
        .btn-view-qr:hover { opacity: 0.9; }
        .empty-state {
            text-align: center;
            margin-top: 24px;
            color: #444;
            font-size: 15px;
        }
        @media (max-width: 600px) {
            .ticket-card { flex-direction: column; align-items: flex-start; }
            .ticket-right { width: 100%; flex-direction: row; justify-content: space-between; align-items: center; }
        }
    </style>
</head>
<body>
<?php renderTopBar(); ?>

<div class="container">
    <h1 class="page-title">PURCHASED TICKETS</h1>

    <?php if (!$cusId): ?>
        <div class="lookup-card">
            <form method="POST" class="lookup-form">
                <input type="text" name="lookup_code" class="lookup-input"
                       placeholder="Enter your Ticket ID (e.g. TIC2011) or Payment ID (e.g. PAY001)"
                       value="<?= htmlspecialchars($_POST['lookup_code'] ?? '') ?>">
                <button type="submit" class="lookup-btn">FIND TICKET</button>
            </form>
            <?php if ($lookupError): ?>
                <p style="color:#d9534f; font-size:13px; font-weight:700; margin-top:8px;"><?= htmlspecialchars($lookupError) ?></p>
            <?php endif; ?>
            <p style="font-size:12px; color:#64748b; margin-top:8px;">
                Booked with an account? <a href="login.php" style="color:#5a827a; font-weight:700;">Sign in here</a> to view all your tickets.
            </p>
        </div>
    <?php endif; ?>

    <?php if ($cusId && empty($tickets)): ?>
        <div class="empty-state">
            <p style="margin-bottom: 16px;">No tickets purchased yet.</p>
            <a href="book_ticket.php" class="pill-btn btn-teal">BOOK TICKET</a>
        </div>
    <?php elseif (!empty($tickets)): ?>
        <div class="tickets-list">
            <?php
            $ticketNum = count($tickets);
            foreach ($tickets as $t):
                $bookDate    = !empty($t['visit_date']) ? date('j M Y', strtotime($t['visit_date'])) : '-';
                $nationality = $t['TYP_NAME'] ?? ($t['TYP_ID'] === 'TYP002' ? 'Non-Malaysian' : 'Malaysian');
                $price       = number_format((float)($t['TYP_PRICE'] ?? 0), 2);
            ?>
                <div class="ticket-card">
                    <div class="ticket-left">
                        <h3>#<?= $ticketNum-- ?> Ticket</h3>
                        <div class="ticket-meta">
                            <div>
                                <span><strong>Ticket ID :</strong> <?= htmlspecialchars($t['TIC_ID']) ?></span>
                                <span><strong>Payment ID :</strong> <?= htmlspecialchars($t['PAY_ID']) ?></span>
                            </div>
                            <div>
                                <span><strong>Book date:</strong> <?= htmlspecialchars($bookDate) ?></span>
                                <span><strong>Nationality:</strong> <?= htmlspecialchars($nationality) ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="ticket-right">
                        <div class="ticket-price">Total Price : RM <?= $price ?></div>
                        <a href="ticket_qr.php?tic_id=<?= urlencode($t['TIC_ID']) ?>" class="btn-view-qr">VIEW TICKET QR</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>