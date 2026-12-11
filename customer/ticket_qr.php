<?php
require_once 'db.php';

$cusId  = $_SESSION['CUS_ID'] ?? $_SESSION['user_id'] ?? null;
$ticId  = trim($_GET['tic_id'] ?? '');
$ticket = null;

if ($ticId !== '') {
    $visitCol    = null;
    $hasTicPrice = false;

    $colRes = $conn->query('SHOW COLUMNS FROM TICKET');
    while ($c = $colRes->fetch_assoc()) {
        if (in_array($c['Field'], ['TIC_VISIT_DATE', 'VISIT_DATE', 'TIC_DATE'], true)) {
            $visitCol = $c['Field'];
        }
        if ($c['Field'] === 'TIC_PRICE') {
            $hasTicPrice = true;
        }
    }

    $dateSelect  = $visitCol ? "t.`$visitCol` AS visit_date" : "p.PAY_DATE AS visit_date";
    $priceSelect = $hasTicPrice
        ? "COALESCE(t.TIC_PRICE, tt.TYP_PRICE, 0) AS ticket_price"
        : "COALESCE(tt.TYP_PRICE, 0) AS ticket_price";

    $sql = "SELECT t.TIC_ID, t.TYP_ID, $dateSelect, $priceSelect,
                   tt.TYP_NAME,
                   p.PAY_ID, p.CUS_ID, p.PAY_AMOUNT
            FROM TICKET t
            INNER JOIN PAYMENT p ON t.PAY_ID = p.PAY_ID
            LEFT JOIN TICKET_TYPE tt ON t.TYP_ID = tt.TYP_ID
            WHERE t.TIC_ID = ?
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $ticId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    // Allow guest tickets (CUS_ID is null/empty) or tickets owned by the logged-in user
    if ($row && (empty($row['CUS_ID']) || $row['CUS_ID'] === $cusId)) {
        $ticket = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket QR Pass - Jasin Mini Zoo</title>
    <!-- Import qrcode.js library to generate QR code -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        .qr-wrapper {
            max-width: 520px;
            margin: 18px auto 0;
        }
        .pass-card {
            background: #fff;
            border: 1.5px solid #cbd5e1;
            border-top: 6px solid #45aca3;
            border-radius: 12px;
            padding: 26px 28px;
            text-align: center;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
        }
        .pass-heading {
            font-family: 'Oswald', sans-serif;
            font-size: 22px;
            color: #111;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .pass-sub {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 18px;
        }
        .qr-box {
            display: inline-block;
            padding: 14px;
            border: 2px solid #45aca3;
            border-radius: 10px;
            background: #fff;
            margin-bottom: 14px;
        }
        .guest-warning-note {
            color: #d90404;
            font-size: 13px;
            font-weight: 700;
            text-align: center;
            margin: 0 0 16px;
            line-height: 1.4;
        }
        .pass-details {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px 18px;
            text-align: left;
            font-size: 14px;
            line-height: 1.8;
            margin-bottom: 20px;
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
        .action-row {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn-download {
            background: #45aca3;
            color: #fff;
            border: none;
            border-radius: 999px;
            padding: 10px 24px;
            font-family: 'Oswald', sans-serif;
            font-size: 15px;
            letter-spacing: 0.5px;
            cursor: pointer;
        }
        .btn-download:hover {
            opacity: 0.92;
        }
        .empty-state {
            text-align: center;
            margin-top: 28px;
            color: #444;
        }
    </style>
</head>
<body>
<?php renderTopBar(); ?>

<div class="container">
    <h1 class="page-title">TICKET QR PASS</h1>

    <?php if (!$ticket): ?>
        <div class="empty-state">
            <p style="margin-bottom: 16px;">Ticket not found or you do not have permission to view this ticket.</p>
            <a href="purchased_tickets.php" class="pill-btn btn-teal">BACK TO TICKETS</a>
        </div>
    <?php else: ?>
        <?php
            $visitDate   = !empty($ticket['visit_date']) ? date('d M Y', strtotime($ticket['visit_date'])) : '-';
            $nationality = $ticket['TYP_NAME'] ?? ($ticket['TYP_ID'] === 'TYP002' ? 'Non-Malaysian' : 'Malaysian');
            $price       = number_format((float)($ticket['ticket_price'] ?? 0), 2);
        ?>
        <div class="qr-wrapper">
            <div class="pass-card">
                <div class="pass-heading">JASIN MINI ZOO E-TICKET</div>
                <div class="pass-sub">Present this QR code at the entrance counter</div>

                <!-- Render scannable QR code inside this box -->
                <div class="qr-box" id="ticketQr"></div>

                <?php if (!$cusId): ?>
                    <p class="guest-warning-note">
                        &#9888; Please download your QR ticket or save your Ticket / Payment ID before leaving.
                    </p>
                <?php endif; ?>

                <div class="pass-details">
                    <div class="detail-row">
                        <span><strong>Ticket ID</strong></span>
                        <span><?= htmlspecialchars($ticket['TIC_ID']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span><strong>Payment ID</strong></span>
                        <span><?= htmlspecialchars($ticket['PAY_ID']) ?></span>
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

                <div class="action-row">
                    <!-- Trigger PNG pass download -->
                    <button type="button" class="btn-download" onclick="downloadTicketPass()">DOWNLOAD QR TICKET</button>
                    <a href="purchased_tickets.php" class="pill-btn btn-brown">BACK TO TICKETS</a>
                </div>
            </div>
        </div>

        <script>
        // Pass PHP ticket data into JavaScript to generate scannable QR code
        const ticketData = {
            ticId: <?= json_encode($ticket['TIC_ID']) ?>,
            payId: <?= json_encode($ticket['PAY_ID']) ?>,
            visitDate: <?= json_encode($visitDate) ?>,
            nationality: <?= json_encode($nationality) ?>,
            price: <?= json_encode('RM ' . $price) ?>
        };

        new QRCode(document.getElementById('ticketQr'), {
            text: `JASIN-MINI-ZOO|${ticketData.ticId}|${ticketData.payId}|${ticketData.visitDate}`,
            width: 190,
            height: 190,
            colorDark: '#111111',
            colorLight: '#ffffff'
        });

        function downloadTicketPass() {
            // Grab generated QR canvas (or fallback image) from qrcode.js
            const qrSource = document.querySelector('#ticketQr canvas') || document.querySelector('#ticketQr img');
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
            ctx.fillText(`Ticket ID: ${ticketData.ticId}`, out.width / 2, 336);

            ctx.fillStyle = '#334155';
            ctx.font = '15px Arial, sans-serif';
            ctx.fillText(`Payment ID: ${ticketData.payId}`, out.width / 2, 368);
            ctx.fillText(`Visit Date: ${ticketData.visitDate}`, out.width / 2, 398);
            ctx.fillText(`Type: ${ticketData.nationality} (${ticketData.price})`, out.width / 2, 428);

            ctx.fillStyle = '#64748b';
            ctx.font = '12px Arial, sans-serif';
            ctx.fillText('Keep this Ticket ID to retrieve your ticket anytime.', out.width / 2, 478);

            // Convert canvas to PNG and trigger browser download
            const link = document.createElement('a');
            link.download = `${ticketData.ticId}_JasinMiniZoo.png`;
            link.href = out.toDataURL('image/png');
            link.click();
        }
        </script>
    <?php endif; ?>
</div>
</body>
</html>