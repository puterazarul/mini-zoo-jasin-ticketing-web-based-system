<?php
require_once 'db.php';

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    header('Location: cart.php');
    exit;
}

$subtotal = 0.0;
foreach ($cart as $item) {
    $subtotal += (float)($item['TYP_PRICE'] ?? 0);
}

$promo           = $_SESSION['promo'] ?? null;
$prmId           = $promo['PRM_ID'] ?? null;
$promoCode       = $promo['PRM_CODE'] ?? '';
$discountPercent = (float)($promo['PRM_DISCOUNT_PCENT'] ?? 0);
$discountAmount  = round($subtotal * ($discountPercent / 100), 2);
$totalAmount     = max(0.00, round($subtotal - $discountAmount, 2));

$cusId    = $_SESSION['CUS_ID'] ?? $_SESSION['user_id'] ?? null;
$error    = '';
$otpError = '';

/**
 * Saves PAYMENT and TICKET records after OTP verification succeeds.
 */
function processConfirmedPayment(
    mysqli $conn,
    array $cart,
    float $totalAmount,
    float $discountAmount,
    ?string $prmId,
    ?string $cusId
): void {
    $payCols = [];
    $colRes = $conn->query('SHOW COLUMNS FROM PAYMENT');
    while ($c = $colRes->fetch_assoc()) {
        $payCols[$c['Field']] = $c;
    }

    if (isset($payCols['CUS_ID']) && $payCols['CUS_ID']['Null'] === 'NO' && !$cusId) {
        header('Location: login.php');
        exit;
    }

    $ticCols = [];
    $tColRes = $conn->query('SHOW COLUMNS FROM TICKET');
    while ($tc = $tColRes->fetch_assoc()) {
        $ticCols[$tc['Field']] = $tc;
    }

    // Fetch customer name if PAY_BUYER_NAME exists in PAYMENT
    $buyerName = $_SESSION['CUS_NAME'] ?? $_SESSION['user_name'] ?? '';
    if ($buyerName === '' && $cusId && isset($payCols['PAY_BUYER_NAME'])) {
        $nameStmt = $conn->prepare('SELECT CUS_NAME FROM CUSTOMER WHERE CUS_ID = ? LIMIT 1');
        $nameStmt->bind_param('s', $cusId);
        $nameStmt->execute();
        $nameRow = $nameStmt->get_result()->fetch_assoc();
        $buyerName = $nameRow['CUS_NAME'] ?? 'Customer';
    } elseif ($buyerName === '') {
        $buyerName = 'Customer';
    }

    $conn->begin_transaction();

    try {
        $payId     = generateNextId($conn, 'PAYMENT', 'PAY_ID', 'PAY', 3, 1);
        $payMethod = 'Credit/Debit Card';
        $icPic     = $_SESSION['pay_ic_pic'] ?? null;
        $nowDate   = date('Y-m-d');
        $nowStamp  = date('Y-m-d H:i:s');

        $insertFields = ['PAY_ID'];
        $placeholders = ['?'];
        $types        = 's';
        $values       = [$payId];

        if (isset($payCols['CUS_ID'])) {
            $insertFields[] = 'CUS_ID';
            $placeholders[] = '?';
            $types         .= 's';
            $values[]       = $cusId;
        }
        if (isset($payCols['PAY_DISCOUNT']) && $discountAmount > 0) {
            $insertFields[] = 'PAY_DISCOUNT';
            $placeholders[] = '?';
            $types         .= 'd';
            $values[]       = $discountAmount;
        }
        foreach (['PAY_AMOUNT', 'PAY_TOTAL', 'TOTAL_AMOUNT'] as $amtCol) {
            if (isset($payCols[$amtCol])) {
                $insertFields[] = $amtCol;
                $placeholders[] = '?';
                $types         .= 'd';
                $values[]       = $totalAmount;
                break;
            }
        }
        foreach (['PAY_METHOD', 'PAYMENT_METHOD'] as $mCol) {
            if (isset($payCols[$mCol])) {
                $insertFields[] = $mCol;
                $placeholders[] = '?';
                $types         .= 's';
                $values[]       = $payMethod;
                break;
            }
        }
        foreach (['PAY_DATE', 'PAYMENT_DATE', 'CREATED_AT'] as $dCol) {
            if (isset($payCols[$dCol])) {
                $insertFields[] = $dCol;
                $placeholders[] = '?';
                $types         .= 's';
                $values[]       = str_contains(strtolower($payCols[$dCol]['Type']), 'datetime') ? $nowStamp : $nowDate;
                break;
            }
        }
        if (isset($payCols['PAY_BUYER_NAME'])) {
            $insertFields[] = 'PAY_BUYER_NAME';
            $placeholders[] = '?';
            $types         .= 's';
            $values[]       = $buyerName;
        }
        if (isset($payCols['PAY_IC_PIC'])) {
            $insertFields[] = 'PAY_IC_PIC';
            $placeholders[] = '?';
            $types         .= 's';
            $values[]       = $icPic;
        }
        if (isset($payCols['PRM_ID']) && $prmId !== null) {
            $insertFields[] = 'PRM_ID';
            $placeholders[] = '?';
            $types         .= 's';
            $values[]       = $prmId;
        }
        if (isset($payCols['PAY_STATUS'])) {
            $insertFields[] = 'PAY_STATUS';
            $placeholders[] = '?';
            $types         .= 's';
            $values[]       = 'COMPLETED';
        }

        $sql = 'INSERT INTO PAYMENT (' . implode(', ', $insertFields) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$values);
        $stmt->execute();

        foreach ($cart as $item) {
            $ticId     = generateNextId($conn, 'TICKET', 'TIC_ID', 'TIC', 4, 2011);
            $typId     = $item['TYP_ID'] ?? 'TYP001';
            $ticPrice  = (float)($item['TYP_PRICE'] ?? 0);
            $visitDate = $item['visit_date'] ?? ($_SESSION['visit_date'] ?? $nowDate);

            $tFields = ['TIC_ID', 'PAY_ID', 'TYP_ID'];
            $tPlace  = ['?', '?', '?'];
            $tTypes  = 'sss';
            $tVals   = [$ticId, $payId, $typId];

            foreach (['TIC_VISIT_DATE', 'VISIT_DATE', 'TIC_DATE'] as $vCol) {
                if (isset($ticCols[$vCol])) {
                    $tFields[] = $vCol;
                    $tPlace[]  = '?';
                    $tTypes   .= 's';
                    $tVals[]   = $visitDate;
                    break;
                }
            }
            if (isset($ticCols['TIC_PRICE'])) {
                $tFields[] = 'TIC_PRICE';
                $tPlace[]  = '?';
                $tTypes   .= 'd';
                $tVals[]   = $ticPrice;
            }
            foreach (['TIC_STATUS', 'STATUS'] as $sCol) {
                if (isset($ticCols[$sCol])) {
                    $tFields[] = $sCol;
                    $tPlace[]  = '?';
                    $tTypes   .= 's';
                    $tVals[]   = 'VALID';
                    break;
                }
            }

            $tSql = 'INSERT INTO TICKET (' . implode(', ', $tFields) . ') VALUES (' . implode(', ', $tPlace) . ')';
            $tStmt = $conn->prepare($tSql);
            $tStmt->bind_param($tTypes, ...$tVals);
            $tStmt->execute();
        }

        $conn->commit();

        $_SESSION['last_pay_id'] = $payId;
        $_SESSION['cart'] = [];
        unset($_SESSION['pay_ic_pic'], $_SESSION['otp_pending'], $_SESSION['guest_pay_ids'], $_SESSION['promo']);
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'submit_card';

    if ($action === 'cancel_otp') {
        unset($_SESSION['otp_pending']);
    } elseif ($action === 'resend_otp' && isset($_SESSION['otp_pending'])) {
        $_SESSION['otp_pending']['otp_code']   = (string)random_int(100000, 999999);
        $_SESSION['otp_pending']['expires_at'] = time() + 180;
        $_SESSION['otp_pending']['attempts']   = 0;
    } elseif ($action === 'verify_otp' && isset($_SESSION['otp_pending'])) {
        $enteredOtp = trim($_POST['otp_code'] ?? '');
        $pending    = &$_SESSION['otp_pending'];

        if (time() > $pending['expires_at']) {
            unset($_SESSION['otp_pending']);
            $error = 'OTP expired. Please submit your card details again.';
        } elseif ($enteredOtp !== $pending['otp_code']) {
            $pending['attempts']++;
            $remaining = 3 - $pending['attempts'];
            if ($remaining <= 0) {
                unset($_SESSION['otp_pending']);
                $error = 'Too many failed OTP attempts. Transaction blocked for security.';
            } else {
                $otpError = "Invalid OTP code. $remaining attempt(s) remaining.";
            }
        } else {
            processConfirmedPayment($conn, $cart, $totalAmount, $discountAmount, $prmId, $cusId);
            header('Location: confirm.php');
            exit;
        }
    } elseif ($action === 'submit_card') {
        $cardNumber = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
        $cvv        = trim($_POST['cvv'] ?? '');
        $expMonth   = trim($_POST['exp_month'] ?? '');
        $expYear    = trim($_POST['exp_year'] ?? '');

        $fullYear = (int)('20' . $expYear);
        $curYear  = (int)date('Y');
        $curMonth = (int)date('m');

        // Accept any 16-digit number
        if (!preg_match('/^\d{16}$/', $cardNumber)) {
            $error = 'Invalid card number. Please enter a 16-digit card number.';
        } elseif (!preg_match('/^\d{3,4}$/', $cvv)) {
            $error = 'Please enter a valid 3 or 4-digit CVV.';
        } elseif (!preg_match('/^(0[1-9]|1[0-2])$/', $expMonth) || !preg_match('/^\d{2}$/', $expYear)) {
            $error = 'Please enter a valid expiry date (MM / YY).';
        } elseif ($fullYear < $curYear || ($fullYear === $curYear && (int)$expMonth < $curMonth)) {
            $error = 'This card has expired. Please use a valid card.';
        } else {
            $_SESSION['otp_pending'] = [
                'otp_code'    => (string)random_int(100000, 999999),
                'masked_card' => '•••• •••• •••• ' . substr($cardNumber, -4),
                'expires_at'  => time() + 180,
                'attempts'    => 0,
            ];
        }
    }
}

$otpPending = $_SESSION['otp_pending'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Checkout - Jasin Mini Zoo</title>
    <style>
        .checkout-box {
            background: #fff;
            border: 1.5px solid #8a3ffc;
            max-width: 780px;
            margin: 0 auto;
            padding: 32px 36px;
            display: grid;
            grid-template-columns: 1fr 270px;
            gap: 32px;
            align-items: start;
        }
        .left-col {
            border-right: 1px solid #b5b5b5;
            padding-right: 32px;
        }
        .header-flex {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }
        .section-heading {
            font-family: 'Oswald', sans-serif;
            font-size: 18px;
            letter-spacing: 0.4px;
            color: #111;
        }
        .demo-fill-link {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #334155;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 8px;
            border-radius: 4px;
            cursor: pointer;
        }
        .demo-fill-link:hover { background: #e2e8f0; }
        .mc-circles {
            display: flex;
            align-items: center;
            margin-bottom: 16px;
        }
        .mc-circles span {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: inline-block;
        }
        .mc-red { background: #eb001b; }
        .mc-orange { background: #f79e1b; margin-left: -9px; opacity: 0.92; }

        .form-row-2 {
            display: grid;
            grid-template-columns: 1fr 90px;
            gap: 12px;
            margin-bottom: 16px;
        }
        .field-label {
            display: block;
            font-size: 13px;
            color: #333;
            margin-bottom: 5px;
        }
        .pay-input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #999;
            border-radius: 6px;
            font-size: 14px;
        }
        .pay-input:focus {
            outline: none;
            border-color: #1668dc;
            box-shadow: 0 0 0 2px rgba(22, 104, 220, 0.15);
        }
        .expiry-row {
            display: flex;
            gap: 10px;
            margin-bottom: 24px;
        }
        .expiry-row input {
            width: 68px;
            text-align: center;
        }
        .btn-pay {
            display: block;
            width: 100%;
            background: #1668dc;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 11px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            margin-bottom: 10px;
        }
        .btn-pay:hover { background: #1256b8; }
        .btn-cancel {
            display: block;
            width: 100%;
            background: #d90404;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 11px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            text-align: center;
        }
        .btn-cancel:hover { background: #b80303; }

        /* Right Summary Box */
        .summary-card {
            background: #87e4fa;
            border: 1px solid #6ab9cc;
            border-radius: 10px;
            padding: 20px 22px;
            min-height: 290px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .summary-title {
            text-align: center;
            font-size: 19px;
            font-weight: 700;
            padding-bottom: 10px;
            border-bottom: 1px solid #4c8c9c;
            margin-bottom: 14px;
        }
        .summary-line {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .summary-line.discount {
            color: #b91c1c;
            font-size: 13px;
        }
        .summary-footer {
            border-top: 1px solid #4c8c9c;
            padding-top: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 16px;
            font-weight: 700;
        }
        .summary-footer span:last-child {
            font-size: 19px;
        }
        .err-banner {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            padding: 9px 12px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 14px;
        }

        /* Modals */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        .modal-card {
            background: #fff;
            border-radius: 12px;
            padding: 26px 30px;
            width: 390px;
            max-width: 92vw;
            text-align: center;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.25);
        }
        .modal-title {
            color: #d90404;
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .modal-text {
            font-size: 13px;
            color: #333;
            margin-bottom: 18px;
        }
        .modal-confirm-btn {
            display: block;
            width: 100%;
            background: #d90404;
            color: #fff;
            text-decoration: none;
            padding: 10px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .modal-dismiss-btn {
            background: none;
            border: none;
            color: #666;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
        }

        /* Bank OTP Modal Styles */
        .otp-bank-badge {
            display: inline-block;
            background: #0f172a;
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.8px;
            padding: 4px 10px;
            border-radius: 999px;
            margin-bottom: 10px;
        }
        .otp-title {
            font-size: 18px;
            font-weight: 700;
            color: #111;
            margin-bottom: 6px;
        }
        .otp-meta {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 12px;
            color: #334155;
            margin: 12px 0;
            text-align: left;
            line-height: 1.6;
        }
        .dev-sms-box {
            background: #fef9c3;
            border: 1px dashed #eab308;
            color: #854d0e;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 12px;
            margin-bottom: 14px;
        }
        .otp-input {
            width: 100%;
            padding: 11px;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 8px;
            text-align: center;
            border: 1.5px solid #94a3b8;
            border-radius: 8px;
            margin-bottom: 14px;
        }
        .otp-input:focus {
            outline: none;
            border-color: #1668dc;
        }
        .otp-links {
            display: flex;
            justify-content: space-between;
            margin-top: 8px;
        }
        .link-btn {
            background: none;
            border: none;
            color: #1668dc;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: underline;
        }
        .link-btn.danger { color: #d90404; }

        @media (max-width: 720px) {
            .checkout-box { grid-template-columns: 1fr; padding: 22px; }
            .left-col { border-right: none; padding-right: 0; border-bottom: 1px solid #ccc; padding-bottom: 22px; }
        }
    </style>
</head>
<body>
<?php renderTopBar(); ?>
<div class="container">
    <?php renderStepper('CHECKOUT'); ?>
    <h1 class="page-title">CHECKOUT</h1>

    <div class="checkout-box">
        <div class="left-col">
            <div class="header-flex">
                <div class="section-heading">CREDIT CARD/DEBIT CARD PAYMENT</div>
                <button type="button" class="demo-fill-link" onclick="fillDemoCard()">Fill Demo Card</button>
            </div>
            <div class="mc-circles">
                <span class="mc-red"></span>
                <span class="mc-orange"></span>
            </div>

            <?php if ($error): ?>
                <div class="err-banner"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="action" value="submit_card">
                <div class="form-row-2">
                    <div>
                        <label class="field-label" for="card_number">Card Number</label>
                        <input type="text" id="card_number" name="card_number" class="pay-input"
                               placeholder="1234 5678 1234 5678" maxlength="19" inputmode="numeric" required
                               value="<?= htmlspecialchars($_POST['card_number'] ?? '') ?>">
                    </div>
                    <div>
                        <label class="field-label" for="cvv">CVV</label>
                        <input type="text" id="cvv" name="cvv" class="pay-input"
                               placeholder="123" maxlength="4" inputmode="numeric" required
                               value="<?= htmlspecialchars($_POST['cvv'] ?? '') ?>">
                    </div>
                </div>

                <label class="field-label">Expiry Date</label>
                <div class="expiry-row">
                    <input type="text" id="exp_month" name="exp_month" class="pay-input" placeholder="MM" maxlength="2" inputmode="numeric" required
                           value="<?= htmlspecialchars($_POST['exp_month'] ?? '') ?>">
                    <input type="text" id="exp_year" name="exp_year" class="pay-input" placeholder="YY" maxlength="2" inputmode="numeric" required
                           value="<?= htmlspecialchars($_POST['exp_year'] ?? '') ?>">
                </div>

                <button type="submit" class="btn-pay">Pay now</button>
                <button type="button" class="btn-cancel" onclick="openCancelModal()">Cancel</button>
            </form>
        </div>

        <!-- Right Payment Summary Box -->
        <div class="summary-card">
            <div>
                <div class="summary-title">Payment</div>
                <div class="summary-line">
                    <span>Total (<?= count($cart) ?> ticket<?= count($cart) > 1 ? 's' : '' ?>)</span>
                    <span>RM<?= number_format($subtotal, 2) ?></span>
                </div>
                <?php if ($discountAmount > 0): ?>
                    <div class="summary-line discount">
                        <span>Discount (<?= htmlspecialchars($promoCode) ?> - <?= (float)$discountPercent ?>%)</span>
                        <span>-RM<?= number_format($discountAmount, 2) ?></span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="summary-footer">
                <span>Total amount</span>
                <span>RM<?= number_format($totalAmount, 2) ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Bank OTP Verification Modal -->
<?php if ($otpPending): ?>
<div class="modal-overlay" style="display:flex;">
    <div class="modal-card">
        <span class="otp-bank-badge">&#128274; BANK OTP VERIFICATION</span>
        <div class="otp-title">Enter 6-Digit SMS OTP</div>
        <p style="font-size:12px; color:#64748b;">A one-time password has been sent to the cardholder's registered mobile number.</p>

        <div class="otp-meta">
            <div><strong>Merchant:</strong> Jasin Mini Zoo</div>
            <div><strong>Amount:</strong> RM<?= number_format($totalAmount, 2) ?></div>
            <div><strong>Card:</strong> <?= htmlspecialchars($otpPending['masked_card']) ?></div>
        </div>

        <div class="dev-sms-box">
            <b>DEV MODE (Simulated SMS):</b> Your bank OTP is <strong style="font-size:15px; letter-spacing:1px;"><?= htmlspecialchars($otpPending['otp_code']) ?></strong>
        </div>

        <?php if ($otpError): ?>
            <div class="err-banner"><?= htmlspecialchars($otpError) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="otp_code" class="otp-input" maxlength="6" placeholder="••••••" inputmode="numeric" autofocus>
            <button type="submit" name="action" value="verify_otp" class="btn-pay">Verify &amp; Complete Payment</button>

            <div class="otp-links">
                <button type="submit" name="action" value="resend_otp" class="link-btn" formnovalidate>Resend OTP</button>
                <button type="submit" name="action" value="cancel_otp" class="link-btn danger" formnovalidate>Cancel Verification</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Cancel Payment Confirmation Modal -->
<div class="modal-overlay" id="cancelModal" onclick="if(event.target===this) closeCancelModal()">
    <div class="modal-card">
        <div class="modal-title">Cancel Payment</div>
        <p class="modal-text">Are you sure want to cancel this payment?</p>
        <a href="cart.php" class="modal-confirm-btn">Yes, Cancel</a>
        <button type="button" class="modal-dismiss-btn" onclick="closeCancelModal()">No, Go Back</button>
    </div>
</div>

<script>
document.getElementById('card_number').addEventListener('input', function () {
    let digits = this.value.replace(/\D/g, '').substring(0, 16);
    this.value = digits.replace(/(\d{4})(?=\d)/g, '$1 ');
});

document.getElementById('cvv').addEventListener('input', function () {
    this.value = this.value.replace(/\D/g, '').substring(0, 4);
});

document.querySelectorAll('#exp_month, #exp_year').forEach(el => {
    el.addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').substring(0, 2);
    });
});

function fillDemoCard() {
    document.getElementById('card_number').value = '4532 0151 1283 0366';
    document.getElementById('cvv').value = '123';
    document.getElementById('exp_month').value = '12';
    document.getElementById('exp_year').value = '28';
}

function openCancelModal() {
    document.getElementById('cancelModal').style.display = 'flex';
}

function closeCancelModal() {
    document.getElementById('cancelModal').style.display = 'none';
}
</script>
</body>
</html>