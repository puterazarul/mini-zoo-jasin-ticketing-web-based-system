<?php
require_once 'db.php';

$cusId = $_SESSION['CUS_ID']
    ?? $_SESSION['cus_id']
    ?? $_SESSION['customer_id']
    ?? $_SESSION['user_id']
    ?? ($_SESSION['customer']['CUS_ID'] ?? $_SESSION['user']['CUS_ID'] ?? null);

$lastPayId   = $_SESSION['last_pay_id'] ?? '';
$guestPayIds = $_SESSION['guest_pay_ids'] ?? [];
$payId       = trim($_GET['pay_id'] ?? $lastPayId);

$emailNotice = $_SESSION['email_notice'] ?? '';
unset($_SESSION['email_notice']);

$payment = null;
$tickets = [];

if ($payId !== '') {
    // Inspect PAYMENT columns dynamically
    $payCols = [];
    $pColRes = $conn->query('SHOW COLUMNS FROM PAYMENT');
    while ($c = $pColRes->fetch_assoc()) {
        $payCols[$c['Field']] = true;
    }

    $amtCol  = isset($payCols['PAY_AMOUNT']) ? 'PAY_AMOUNT' : (isset($payCols['PAY_TOTAL']) ? 'PAY_TOTAL' : 'TOTAL_AMOUNT');
    $dateCol = isset($payCols['PAY_DATE']) ? 'PAY_DATE' : (isset($payCols['PAYMENT_DATE']) ? 'PAYMENT_DATE' : 'CREATED_AT');

    $selectFields = [
        'PAY_ID',
        isset($payCols['CUS_ID']) ? 'CUS_ID' : 'NULL AS CUS_ID',
        "`$amtCol` AS pay_amount",
        "`$dateCol` AS pay_date",
        isset($payCols['PAY_DISCOUNT']) ? 'PAY_DISCOUNT' : '0 AS PAY_DISCOUNT',
        isset($payCols['PAY_BUYER_NAME']) ? 'PAY_BUYER_NAME' : "'' AS PAY_BUYER_NAME",
        isset($payCols['PAY_EMAIL']) ? 'PAY_EMAIL' : "'' AS PAY_EMAIL",
    ];

    $pStmt = $conn->prepare('SELECT ' . implode(', ', $selectFields) . ' FROM PAYMENT WHERE PAY_ID = ? LIMIT 1');
    $pStmt->bind_param('s', $payId);
    $pStmt->execute();
    $pRow = $pStmt->get_result()->fetch_assoc();

    // Verify access: current checkout session, guest session list, or logged-in owner
    $isAllowed = $pRow && (
        ($payId === $lastPayId) ||
        in_array($payId, $guestPayIds, true) ||
        ($cusId && ($pRow['CUS_ID'] ?? '') === $cusId)
    );

    if ($isAllowed) {
        $payment = $pRow;

        // Inspect TICKET columns dynamically
        $ticCols = [];
        $tColRes = $conn->query('SHOW COLUMNS FROM TICKET');
        while ($tc = $tColRes->fetch_assoc()) {
            $ticCols[$tc['Field']] = true;
        }

        $visitCol = null;
        foreach (['TIC_VISIT_DATE', 'VISIT_DATE', 'TIC_DATE'] as $vCol) {
            if (isset($ticCols[$vCol])) {
                $visitCol = $vCol;
                break;
            }
        }

        $dateSelect  = $visitCol ? "t.`$visitCol` AS visit_date" : "p.`$dateCol` AS visit_date";
        $priceSelect = isset($ticCols['TIC_PRICE'])
            ? "COALESCE(t.TIC_PRICE, tt.TYP_PRICE, 0) AS ticket_price"
            : "COALESCE(tt.TYP_PRICE, 0) AS ticket_price";

        $tSql = "SELECT t.TIC_ID, t.TYP_ID, $dateSelect, $priceSelect, tt.TYP_NAME
                 FROM TICKET t
                 INNER JOIN PAYMENT p ON t.PAY_ID = p.PAY_ID
                 LEFT JOIN TICKET_TYPE tt ON t.TYP_ID = tt.TYP_ID
                 WHERE t.PAY_ID = ?
                 ORDER BY t.TIC_ID ASC";

        $tStmt = $conn->prepare($tSql);
        $tStmt->bind_param('s', $payId);
        $tStmt->execute();
        $tRes = $tStmt->get_result();
        while ($tRow = $tRes->fetch_assoc()) {
            $tickets[] = $tRow;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Booking Confirmed - Jasin Mini Zoo</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        .confirm-wrap {
            max-width: 760px;
            margin: 14px auto 40px;
        }
        .receipt-banner {
            background: #eaf8dc;
            border: 1.5px solid #45aca3;
            border-radius: 12px;
            padding: 22px 26px;
            text-align: center;
            margin-bottom: 22px;
        }
        .success-badge {
            display: inline-block;
            background: #2d6a4f;
            color: #fff;
            font-family: 'Oswald', sans-serif;
            font-size: 13px;
            letter-spacing: 0.8px;
            padding: 4px 14px;
            border-radius: 999px;
            margin-bottom: 8px;
        }
        .receipt-title {
            font-family: 'Oswald', sans-serif;
            font-size: 26px;
            color: #111;
            margin-bottom: 6px;
        }
        .receipt-meta {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
            font-size: 14px;
            color: #334155;
            margin-top: 10px;
        }
        .email-notice {
            background: #ffffff;
            border: 1px dashed #45aca3;
            color: #1f4e48;
            font-size: 13px;
            font-weight: 700;
            padding: 8px 14px;
            border-radius: 8px;
            margin-top: 12px;
            display: inline-block;
        }
        .guest-warning-note {
            background: #fee2e2;
            border: 1px solid #fca5a5;
            color: #b91c1c;
            font-size: 13px;
            font-weight: 700;
            text-align: center;
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .tickets-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(310px, 1fr));
            gap: 20px;
        }
        .pass-card {
            background: #fff;
            border: 1.5px solid #cbd5e1;
            border-top: 6px solid #45aca3;
            border-radius: 12px;
            padding: 22px 24px;
            text-align: center;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
        }
        .pass-heading {
            font-family: 'Oswald', sans-serif;
            font-size: 20px;
            color: #111;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }
        .pass-sub {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 14px;
        }
        .qr-box {
            display: inline-block;
            padding: 12px;
            border: 2px solid #45aca3;
            border-radius: 10px;
            background: #fff;
            margin-bottom: 14px;
        }
        .pass-details {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 16px;
            text-align: left;
            font-size: 13px;
            line-height: 1.75;
            margin-bottom: 16px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            border-bottom: 1px dashed #e2e8f0;
            padding: 3px 0;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .btn-download {
            width: 100%;
            background: #45aca3;
            color: #fff;
            border: none;
            border-radius: 999px;
            padding: 10px 20px;
            font-family: 'Oswald', sans-serif;
            font-size: 15px;
            letter-spacing: 0.5px;
            cursor: pointer;
        }
        .btn-download:hover {
            opacity: 0.92;
        }
        .bottom-nav {
            display: flex;
            justify-content: center;
            gap: 14px;
            flex-wrap: wrap;
            margin-top: 28px;
        }
        .empty-state {
            text-align: center;
            margin-top: 32px;
            color: #444;
        }
    </style>
</head>
<body>
<?php renderTopBar(); ?>

<div class="container">
    <?php if (function_exists('renderStepper')) renderStepper('CONFIRM'); ?>
    <h1 class="page-title">E-TICKET CONFIRMATION</h1>

    <?php if (!$payment || empty($tickets)): ?>
        <div class="empty-state">
            <p style="margin-bottom: 16px;">No recent booking found or session expired.</p>
            <a href="index.php" class="pill-btn btn-teal">BACK TO HOME</a>
        </div>
    <?php else: ?>
        <div class="confirm-wrap">
            <div class="receipt-banner">
                <span class="success-badge">&#10003; PAYMENT SUCCESSFUL</span>
                <div class="receipt-title">YOUR E-TICKET IS READY!</div>
                <p style="font-size:13px; color:#475569;">Present the QR code(s) below at the Jasin Mini Zoo entrance counter.</p>

                <div class="receipt-meta">
                    <span><strong>Payment ID:</strong> <?= htmlspecialchars($payment['PAY_ID']) ?></span>
                    <?php if (!empty($payment['PAY_BUYER_NAME'])): ?>
                        <span><strong>Visitor:</strong> <?= htmlspecialchars($payment['PAY_BUYER_NAME']) ?></span>
                    <?php endif; ?>
                    <span><strong>Total Paid:</strong> RM <?= number_format((float)$payment['pay_amount'], 2) ?></span>
                </div>

                <?php if ($emailNotice !== ''): ?>
                    <div><span class="email-notice">&#9993; <?= htmlspecialchars($emailNotice) ?></span></div>
                <?php endif; ?>
            </div>

            <?php if (!$cusId): ?>
                <div class="guest-warning-note">
                    &#9888; You checked out as a guest. Please download your QR ticket PNG(s) or save your Ticket / Payment ID before leaving this page.
                </div>
            <?php endif; ?>

            <div class="tickets-grid">
                <?php
                $jsTickets = [];
                foreach ($tickets as $idx => $t):
                    $visitDate   = !empty($t['visit_date']) ? date('d M Y', strtotime($t['visit_date'])) : '-';
                    $nationality = $t['TYP_NAME'] ?? ($t['TYP_ID'] === 'TYP002' ? 'Non-Malaysian' : 'Malaysian');
                    $price       = number_format((float)($t['ticket_price'] ?? 0), 2);

                    $jsTickets[] = [
                        'ticId'       => $t['TIC_ID'],
                        'payId'       => $payment['PAY_ID'],
                        'visitDate'   => $visitDate,
                        'nationality' => $nationality,
                        'price'       => 'RM ' . $price,
                    ];
                ?>
                    <div class="pass-card">
                        <div class="pass-heading">JASIN MINI ZOO E-TICKET</div>
                        <div class="pass-sub">Ticket #<?= $idx + 1 ?> of <?= count($tickets) ?></div>

                        <div class="qr-box" id="qr-<?= htmlspecialchars($t['TIC_ID']) ?>"></div>

                        <div class="pass-details">
                            <div class="detail-row">
                                <span><strong>Ticket ID</strong></span>
                                <span><?= htmlspecialchars($t['TIC_ID']) ?></span>
                            </div>
                            <div class="detail-row">
                                <span><strong>Payment ID</strong></span>
                                <span><?= htmlspecialchars($payment['PAY_ID']) ?></span>
                            </div>
                            <div class="detail-row">
                                <span><strong>Visit Date</strong></span>
                                <span><?= htmlspecialchars($visitDate) ?></span>
                            </div>
                            <div class="detail-row">
                                <span><strong>Ticket Type</strong></span>
                                <span><?= htmlspecialchars($nationality) ?></span>
                            </div>
                            <div class="detail-row">
                                <span><strong>Price</strong></span>
                                <span>RM <?= $price ?></span>
                            </div>
                        </div>

                        <button type="button" class="btn-download" onclick="downloadTicketPass(<?= $idx ?>)">
                            DOWNLOAD QR TICKET (PNG)
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="bottom-nav">
                <?php if ($cusId): ?>
                    <a href="purchased_tickets.php" class="pill-btn btn-teal">MY PURCHASED TICKETS</a>
                <?php endif; ?>
                <a href="index.php" class="pill-btn btn-brown">BACK TO HOME</a>
            </div>
        </div>

        <script>
        const purchasedTickets = <?= json_encode($jsTickets) ?>;

        purchasedTickets.forEach(t => {
            const container = document.getElementById('qr-' + t.ticId);
            if (!container) return;

            new QRCode(container, {
                text: `JASIN-MINI-ZOO|${t.ticId}|${t.payId}|${t.visitDate}`,
                width: 175,
                height: 175,
                colorDark: '#111111',
                colorLight: '#ffffff'
            });
        });

        function downloadTicketPass(index) {
            const t = purchasedTickets[index];
            if (!t) return;

            const qrSource = document.querySelector(`#qr-${t.ticId} canvas`)
                          || document.querySelector(`#qr-${t.ticId} img`);
            if (!qrSource) return;

            const out = document.createElement('canvas');
            out.width = 420;
            out.height = 520;
            const ctx = out.getContext('2d');

            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, out.width, out.height);

            ctx.fillStyle = '#45aca3';
            ctx.fillRect(0, 0, out.width, 64);
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 22px Arial, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('JASIN MINI ZOO E-TICKET', out.width / 2, 40);

            ctx.drawImage(qrSource, (out.width - 210) / 2, 88, 210, 210);

            ctx.fillStyle = '#111111';
            ctx.font = 'bold 18px Arial, sans-serif';
            ctx.fillText(`Ticket ID: ${t.ticId}`, out.width / 2, 336);

            ctx.fillStyle = '#334155';
            ctx.font = '15px Arial, sans-serif';
            ctx.fillText(`Payment ID: ${t.payId}`, out.width / 2, 368);
            ctx.fillText(`Visit Date: ${t.visitDate}`, out.width / 2, 398);
            ctx.fillText(`Type: ${t.nationality} (${t.price})`, out.width / 2, 428);

            ctx.fillStyle = '#64748b';
            ctx.font = '12px Arial, sans-serif';
            ctx.fillText('Keep this Ticket ID to retrieve your ticket anytime.', out.width / 2, 478);

            const link = document.createElement('a');
            link.download = `${t.ticId}_JasinMiniZoo.png`;
            link.href = out.toDataURL('image/png');
            link.click();
        }
        </script>
    <?php endif; ?>
</div>
</body>
</html>