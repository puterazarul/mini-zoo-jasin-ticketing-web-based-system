<?php
require_once 'db.php';

$promoMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_selected'])) {
    $toRemove = $_POST['selected_items'] ?? [];
    foreach ($toRemove as $idx) {
        unset($_SESSION['cart'][(int)$idx]);
    }
    $_SESSION['cart'] = array_values($_SESSION['cart']);
    header('Location: cart.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_promo'])) {
    $code = strtoupper(trim($_POST['promo_code'] ?? ''));
    if ($code !== '') {
        $stmt = $conn->prepare('SELECT PRM_ID, PRM_CODE, PRM_DISCOUNT_PCENT FROM PROMOTION WHERE PRM_CODE = ? AND CURDATE() BETWEEN PRM_START_DATE AND PRM_END_DATE');
        $stmt->bind_param('s', $code);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $_SESSION['promo'] = $row;
            $promoMessage = "Applied {$row['PRM_CODE']} ({$row['PRM_DISCOUNT_PCENT']}% OFF)";
        } else {
            unset($_SESSION['promo']);
            $promoMessage = 'Invalid or expired promotion code.';
        }
    }
}

$subtotal = 0.00;
foreach ($_SESSION['cart'] as $item) {
    $subtotal += (float)$item['TYP_PRICE'];
}

$discountPercent = (float)($_SESSION['promo']['PRM_DISCOUNT_PCENT'] ?? 0);
$discountAmount  = $subtotal * ($discountPercent / 100);
$totalAmount     = max(0, $subtotal - $discountAmount);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cart - Jasin Mini Zoo</title>
    <style>
        .cart-box {
            background: #eaf8dc; border: 1.5px solid #444; border-radius: 10px;
            padding: 18px 26px 24px; max-width: 560px; margin: 0 auto;
        }
        .cart-toolbar {
            display: flex; justify-content: flex-end; gap: 16px; margin-bottom: 10px;
            font-family: 'Oswald', sans-serif; font-size: 13px;
        }
        .toolbar-btn {
            background: none; border: none; cursor: pointer; font-family: 'Oswald', sans-serif;
            font-size: 13px; display: inline-flex; align-items: center; gap: 4px;
        }
        #removeBtn { color: #d9534f; display: none; }
        #editBtn { color: #6c8a6e; }
        #editBtn.active { color: #d4b106; font-weight: 700; }

        .cart-item {
            background: #fff; border-radius: 10px; padding: 14px 20px; margin-bottom: 12px;
            display: flex; align-items: center; justify-content: space-between;
        }
        .item-left { display: flex; align-items: center; gap: 18px; }
        .item-num { font-family: 'Oswald', sans-serif; font-size: 20px; color: #3d6b62; }
        .item-details h4 { font-family: 'Oswald', sans-serif; font-size: 17px; color: #3d6b62; }
        .item-details p { font-size: 12px; color: #6c8a6e; margin-top: 2px; }
        .item-right { display: flex; align-items: center; gap: 12px; font-family: 'Oswald', sans-serif; color: #3d6b62; }
        .item-check { display: none; width: 16px; height: 16px; cursor: pointer; }

        .cart-footer-row {
            display: flex; justify-content: space-between; align-items: flex-end;
            margin-top: 18px; gap: 16px; flex-wrap: wrap;
        }
        .promo-group label { display: block; font-family: 'Oswald', sans-serif; font-size: 12px; color: #4d786e; margin-bottom: 4px; }
        .promo-inputs { display: flex; }
        .promo-inputs input { padding: 9px 12px; border: 1px solid #999; border-radius: 6px 0 0 6px; width: 170px; outline: none; }
        .promo-inputs button {
            background: #5a827a; color: #fff; border: 1px solid #5a827a; border-radius: 0 6px 6px 0;
            padding: 9px 22px; font-family: 'Oswald', sans-serif; cursor: pointer;
        }
        .total-box { text-align: right; font-family: 'Oswald', sans-serif; color: #3d6b62; }
        .total-box small { display: block; font-size: 11px; }
        .total-box strong { font-size: 26px; }

        .bottom-actions {
            max-width: 560px; margin: 26px auto 0;
            display: flex; justify-content: space-between; align-items: center;
        }
        .continue-link { font-family: 'Oswald', sans-serif; font-size: 18px; color: #111; text-decoration: underline; }
        .checkout-btn {
            background: #d7f533; color: #111; border: 1.5px solid #8c9e24; border-radius: 8px;
            padding: 10px 36px; font-family: 'Oswald', sans-serif; font-size: 16px; font-weight: 700; text-decoration: none;
        }
    </style>
</head>
<body>
<?php renderTopBar(); ?>
<div class="container">
    <?php renderStepper('CART'); ?>
    <h1 class="page-title">CART</h1>

    <div class="cart-box">
        <form method="POST" id="cartEditForm">
            <div class="cart-toolbar">
                <button type="submit" name="remove_selected" id="removeBtn" class="toolbar-btn">&#128465; REMOVE</button>
                <button type="button" id="editBtn" class="toolbar-btn" onclick="toggleEditMode()">&#9998; EDIT</button>
            </div>

            <?php if (empty($_SESSION['cart'])): ?>
                <p style="text-align:center; padding:24px; color:#555;">Your cart is empty.</p>
            <?php else: ?>
                <?php foreach ($_SESSION['cart'] as $index => $item): ?>
                    <div class="cart-item">
                        <div class="item-left">
                            <span class="item-num">#<?= $index + 1 ?></span>
                            <div class="item-details">
                                <h4><?= strtoupper(htmlspecialchars($item['TYP_NAME'])) ?></h4>
                                <p>&#128197; DATE : <?= strtoupper(date('j M Y', strtotime($item['visit_date']))) ?></p>
                            </div>
                        </div>
                        <div class="item-right">
                            <span>RM <?= number_format($item['TYP_PRICE'], 2) ?></span>
                            <input type="checkbox" name="selected_items[]" value="<?= $index ?>" class="item-check">
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </form>

        <div class="cart-footer-row">
            <form method="POST" class="promo-group">
                <label>PROMOTION CODE</label>
                <div class="promo-inputs">
                    <input type="text" name="promo_code" placeholder="e.g. FIRST40" value="<?= htmlspecialchars($_SESSION['promo']['PRM_CODE'] ?? '') ?>">
                    <button type="submit" name="apply_promo">APPLY</button>
                </div>
                <?php if ($promoMessage): ?>
                    <small style="color:#2d6a4f; font-weight:700;"><?= htmlspecialchars($promoMessage) ?></small>
                <?php endif; ?>
            </form>

            <div class="total-box">
                <small>TOTAL AMOUNT</small>
                <strong>RM <?= number_format($totalAmount, 2) ?></strong>
            </div>
        </div>
    </div>

    <div class="bottom-actions">
        <a href="tickets.php" class="continue-link">CONTINUE SHOPPING</a>
        <?php if (!empty($_SESSION['cart'])): ?>
            <a href="checkout.php" class="checkout-btn">CHECKOUT NOW</a>
        <?php endif; ?>
    </div>
</div>

<script>
let editActive = false;
function toggleEditMode() {
    editActive = !editActive;
    document.getElementById('removeBtn').style.display = editActive ? 'inline-flex' : 'none';
    document.getElementById('editBtn').classList.toggle('active', editActive);
    document.querySelectorAll('.item-check').forEach(cb => {
        cb.style.display = editActive ? 'inline-block' : 'none';
    });
}
</script>
</body>
</html>