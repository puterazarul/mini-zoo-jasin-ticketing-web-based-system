<?php
require_once 'db.php';

$visitDate     = $_SESSION['visit_date'] ?? date('Y-m-d');
$formattedDate = strtoupper(date('j M Y', strtotime($visitDate)));
$icError       = false;
$qtyError      = '';

// Check if logged-in customer already has an IC picture saved in CUSTOMER
$cusId      = $_SESSION['CUS_ID'] ?? $_SESSION['user_id'] ?? null;
$savedIcPic = null;
if ($cusId) {
    $icStmt = $conn->prepare('SELECT CUS_IC_PIC FROM CUSTOMER WHERE CUS_ID = ?');
    $icStmt->bind_param('s', $cusId);
    $icStmt->execute();
    $icRow = $icStmt->get_result()->fetch_assoc();
    if (!empty($icRow['CUS_IC_PIC'])) {
        $savedIcPic = str_starts_with($icRow['CUS_IC_PIC'], 'uploads/')
            ? $icRow['CUS_IC_PIC']
            : 'uploads/ic/' . $icRow['CUS_IC_PIC'];
    }
}

$ticketTypes = [];
$res = $conn->query('SELECT TYP_ID, TYP_NAME, TYP_PRICE FROM TICKET_TYPE ORDER BY TYP_ID ASC');
while ($row = $res->fetch_assoc()) {
    $ticketTypes[$row['TYP_ID']] = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $malaysianQty    = max(0, (int)($_POST['malaysian_qty'] ?? 0));
    $nonMalaysianQty = max(0, (int)($_POST['non_malaysian_qty'] ?? 0));
    $hasNewUpload    = isset($_FILES['ic_picture']) && $_FILES['ic_picture']['error'] === UPLOAD_ERR_OK;

    if ($malaysianQty === 0 && $nonMalaysianQty === 0) {
        $qtyError = 'Please select at least 1 ticket.';
    } elseif ($malaysianQty > 0 && !$hasNewUpload && !$savedIcPic) {
        $icError = true;
    } else {
        if ($malaysianQty > 0) {
            if ($hasNewUpload) {
                $uploadDir = __DIR__ . '/uploads/ic/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $ext = strtolower(pathinfo($_FILES['ic_picture']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $ext = 'jpg';
                }
                $filename = 'ic_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                move_uploaded_file($_FILES['ic_picture']['tmp_name'], $uploadDir . $filename);
                $_SESSION['pay_ic_pic'] = 'uploads/ic/' . $filename;
            } elseif ($savedIcPic) {
                $_SESSION['pay_ic_pic'] = $savedIcPic;
            }
        }

        $mType  = $ticketTypes['TYP001'] ?? ['TYP_ID' => 'TYP001', 'TYP_NAME' => 'Malaysian', 'TYP_PRICE' => 20.00];
        $nmType = $ticketTypes['TYP002'] ?? ['TYP_ID' => 'TYP002', 'TYP_NAME' => 'Non-Malaysian', 'TYP_PRICE' => 40.00];

        for ($i = 0; $i < $malaysianQty; $i++) {
            $_SESSION['cart'][] = [
                'TYP_ID'     => $mType['TYP_ID'],
                'TYP_NAME'   => $mType['TYP_NAME'],
                'TYP_PRICE'  => (float)$mType['TYP_PRICE'],
                'visit_date' => $visitDate,
            ];
        }
        for ($i = 0; $i < $nonMalaysianQty; $i++) {
            $_SESSION['cart'][] = [
                'TYP_ID'     => $nmType['TYP_ID'],
                'TYP_NAME'   => $nmType['TYP_NAME'],
                'TYP_PRICE'  => (float)$nmType['TYP_PRICE'],
                'visit_date' => $visitDate,
            ];
        }

        header('Location: cart.php');
        exit;
    }
}

$mPrice  = $ticketTypes['TYP001']['TYP_PRICE'] ?? 20.00;
$nmPrice = $ticketTypes['TYP002']['TYP_PRICE'] ?? 40.00;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Choose Ticket - Jasin Mini Zoo</title>
    <style>
        .ticket-row { display: flex; align-items: center; gap: 14px; margin-bottom: 18px; flex-wrap: wrap; }
        .ticket-box {
            background: #88d476; border-radius: 8px; padding: 12px 18px; width: 390px;
            display: flex; justify-content: space-between; align-items: center;
        }
        .ticket-info h3 { font-family: 'Oswald', sans-serif; font-size: 16px; color: #111; }
        .ticket-info p { font-family: 'Oswald', sans-serif; font-size: 15px; color: #222; }
        .qty-controls { display: flex; align-items: center; gap: 10px; }
        .qty-btn {
            width: 24px; height: 24px; border-radius: 50%; border: none;
            background: #e9f5e6; font-weight: 700; font-size: 16px; cursor: pointer;
        }
        .qty-val {
            background: #fff; padding: 4px 10px; border-radius: 4px;
            font-weight: 700; min-width: 28px; text-align: center;
        }
        .ic-wrapper { position: relative; }
        .ic-alert {
            position: absolute; top: -32px; left: 0; right: 0; background: #d96b66; color: #fff;
            font-family: 'Oswald', sans-serif; font-size: 11px; text-align: center; padding: 5px;
            display: <?= $icError ? 'block' : 'none' ?>;
        }
        .upload-box {
            display: flex; align-items: center; gap: 10px; background: #e5e7eb;
            border: 1.5px solid #b8bcc2; border-radius: 6px; padding: 10px 14px; cursor: pointer; font-size: 14px;
        }
        .date-badge {
            display: inline-flex; border-radius: 999px; overflow: hidden;
            font-family: 'Oswald', sans-serif; font-size: 14px; margin-left: auto;
        }
        .date-badge .d-left { background: #3d4870; color: #fff; padding: 8px 16px; }
        .date-badge .d-right { background: #e3f527; color: #111; padding: 8px 14px; text-decoration: none; font-weight: 700; }
        .add-cart-btn {
            background: #e69532; color: #fff; border: 1px solid #b5711d; padding: 12px 26px;
            font-family: 'Oswald', sans-serif; font-size: 16px; cursor: pointer;
            margin: 14px 0 32px 115px; display: inline-flex; align-items: center; gap: 14px;
        }
        .promo-banner { background: #eaf8dc; border: 1.5px solid #6b7a5e; padding: 20px; text-align: center; }
        .promo-banner p { font-family: 'Oswald', sans-serif; font-size: 19px; color: #4f6b5c; margin-bottom: 12px; }
        .promo-banner span { color: #d9534f; }
    </style>
</head>
<body>
<?php renderTopBar(); ?>
<div class="container">
    <?php renderStepper('TICKETS'); ?>
    <h1 class="page-title">CHOOSE TICKET</h1>

    <?php if ($qtyError): ?>
        <p style="color:#d9534f; text-align:center; margin-bottom:12px; font-weight:700;"><?= htmlspecialchars($qtyError) ?></p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="ticketForm">
        <div class="ticket-row">
            <div class="ticket-box">
                <div class="ticket-info">
                    <h3>MALAYSIAN (IC REQUIRED)</h3>
                    <p>RM<?= number_format($mPrice, 2) ?></p>
                </div>
                <div class="qty-controls">
                    <button type="button" class="qty-btn" onclick="changeQty('mQty', -1)">-</button>
                    <span class="qty-val" id="mQtyDisplay">1</span>
                    <input type="hidden" name="malaysian_qty" id="mQty" value="1">
                    <button type="button" class="qty-btn" onclick="changeQty('mQty', 1)">+</button>
                </div>
            </div>

            <div class="ic-wrapper">
                <div class="ic-alert" id="icAlert">UPLOAD IC PICTURE</div>
                <label class="upload-box">
                    <span id="icFileName"><?= $savedIcPic ? 'Saved IC ready (or replace)' : 'Upload IC picture' ?></span>
                    <span style="background:#fff; padding:4px 8px; border-radius:4px;">&#8593;</span>
                    <input type="file" name="ic_picture" id="icInput" accept="image/*" style="display:none" onchange="handleFileSelect(this)">
                </label>
            </div>

            <div class="date-badge">
                <span class="d-left"><?= $formattedDate ?></span>
                <a href="book_ticket.php" class="d-right">CHANGE DATE</a>
            </div>
        </div>

        <div class="ticket-row">
            <div class="ticket-box">
                <div class="ticket-info">
                    <h3>NON-MALAYSIAN</h3>
                    <p>RM<?= number_format($nmPrice, 2) ?></p>
                </div>
                <div class="qty-controls">
                    <button type="button" class="qty-btn" onclick="changeQty('nmQty', -1)">-</button>
                    <span class="qty-val" id="nmQtyDisplay">0</span>
                    <input type="hidden" name="non_malaysian_qty" id="nmQty" value="0">
                    <button type="button" class="qty-btn" onclick="changeQty('nmQty', 1)">+</button>
                </div>
            </div>
        </div>

        <button type="submit" class="add-cart-btn">ADD CART &#128722;</button>
    </form>

    <?php if (!$cusId): ?>
        <div class="promo-banner">
            <p>SIGN-IN FOR THE FIRST TIME TO GET <span>40% DISCOUNT VOUCHER</span></p>
            <a href="register.php" class="pill-btn btn-brown" style="border-radius:8px; padding:10px 48px;">Create an account</a>
        </div>
    <?php endif; ?>
</div>

<script>
const hasSavedIc = <?= $savedIcPic ? 'true' : 'false' ?>;

function changeQty(inputId, delta) {
    const input = document.getElementById(inputId);
    const display = document.getElementById(inputId + 'Display');
    let val = parseInt(input.value) + delta;
    if (val < 0) val = 0;
    input.value = val;
    display.textContent = val;
}
function handleFileSelect(input) {
    if (input.files && input.files[0]) {
        document.getElementById('icFileName').textContent = input.files[0].name.substring(0, 18);
        document.getElementById('icAlert').style.display = 'none';
    }
}
document.getElementById('ticketForm').addEventListener('submit', function(e) {
    const mQty = parseInt(document.getElementById('mQty').value);
    const icInput = document.getElementById('icInput');
    if (mQty > 0 && !hasSavedIc && (!icInput.files || icInput.files.length === 0)) {
        e.preventDefault();
        document.getElementById('icAlert').style.display = 'block';
    }
});
</script>
</body>
</html>