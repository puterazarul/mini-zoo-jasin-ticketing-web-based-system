<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host   = '127.0.0.1';
$user   = 'root';
$pass   = '';
$dbname = 'jasin_mini_zoo';

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Clear previous guest booking references once the visitor leaves confirm.php
if (basename($_SERVER['PHP_SELF']) !== 'confirm.php') {
    unset($_SESSION['last_pay_id'], $_SESSION['guest_pay_ids']);
}

/**
 * Generates sequential VARCHAR(10) primary keys (e.g., CUS001, PAY001, TIC2011)
 */
function generateNextId(mysqli $conn, string $table, string $column, string $prefix, int $padLen = 3, int $startNum = 1): string {
    $prefixLen = strlen($prefix) + 1;
    $sql = "SELECT MAX(CAST(SUBSTRING($column, $prefixLen) AS UNSIGNED)) AS max_num FROM $table WHERE $column LIKE ?";
    $stmt = $conn->prepare($sql);
    $like = $prefix . '%';
    $stmt->bind_param('s', $like);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $nextNum = ($row && $row['max_num'] !== null) ? max($startNum, (int)$row['max_num'] + 1) : $startNum;
    return $prefix . str_pad((string)$nextNum, $padLen, '0', STR_PAD_LEFT);
}

function renderTopBar() {
    $isLoggedIn = isset($_SESSION['CUS_ID']) || isset($_SESSION['user_id']);
    ?>
    <header class="topbar">
        <div class="topbar-left">
            <?php if ($isLoggedIn): ?>
                <a href="profile.php" class="pill-btn btn-brown">PROFILE</a>
                <a href="logout.php" class="pill-btn btn-brown">LOG OUT</a>
            <?php else: ?>
                <a href="login.php" class="pill-btn btn-brown">SIGN-IN</a>
            <?php endif; ?>
            <a href="index.php" class="pill-btn btn-teal">RETURN TO WEBSITE</a>
        </div>
        <div class="topbar-right">
            <a href="book_ticket.php" class="pill-btn btn-teal">BOOK TICKET</a>
            <a href="purchased_tickets.php" class="pill-btn btn-teal">TICKETS</a>
            <a href="cart.php" class="pill-btn btn-teal">CART (<?= count($_SESSION['cart']) ?>)</a>
        </div>
    </header>
    <?php
}

function renderStepper(string $activeStep) {
    $steps = [
        'DATE'     => ['url' => 'book_ticket.php', 'icon' => '&#128197;'],
        'TICKETS'  => ['url' => 'tickets.php',     'icon' => '&#127915;'],
        'CART'     => ['url' => 'cart.php',        'icon' => '&#128722;'],
        'CHECKOUT' => ['url' => 'checkout.php',    'icon' => '&#128179;'],
        'CONFIRM'  => ['url' => 'confirm.php',     'icon' => '&#128274;'],
    ];
    echo '<nav class="stepper">';
    $i = 0;
    foreach ($steps as $label => $info) {
        if ($i > 0) {
            echo '<span class="step-arrow">&gt;</span>';
        }
        $activeClass = ($activeStep === $label) ? 'active' : '';
        echo "<a href=\"{$info['url']}\" class=\"step-item $activeClass\">{$info['icon']} $label</a>";
        $i++;
    }
    echo '</nav>';
}
?>
<style>
@import url('https://fonts.googleapis.com/css2?family=Oswald:wght@500;700&family=Roboto:wght@400;500;700&display=swap');

* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: 'Roboto', sans-serif;
    background-color: #f6f7f5;
    background-image: repeating-linear-gradient(0deg, rgba(0,0,0,0.015) 0px, rgba(0,0,0,0.015) 1px, transparent 1px, transparent 4px);
    color: #222;
    min-height: 100vh;
}
.topbar {
    background: #a3f357;
    padding: 14px 28px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.topbar-left, .topbar-right { display: flex; gap: 14px; align-items: center; flex-wrap: wrap; }
.pill-btn {
    display: inline-block;
    padding: 9px 22px;
    border-radius: 999px;
    font-family: 'Oswald', sans-serif;
    font-size: 15px;
    letter-spacing: 0.5px;
    text-decoration: none;
    color: #fff;
    border: 1.5px solid rgba(0,0,0,0.25);
    cursor: pointer;
    transition: opacity 0.15s;
}
.pill-btn:hover { opacity: 0.9; }
.btn-brown { background: #6b5344; }
.btn-teal { background: #5a827a; }

.stepper {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    margin: 22px 0 18px;
    font-family: 'Oswald', sans-serif;
    font-size: 13px;
    color: #666;
}
.step-item { text-decoration: none; color: #777; padding-bottom: 3px; }
.step-item.active { color: #222; font-weight: 700; border-bottom: 2px solid #333; }

.page-title {
    text-align: center;
    font-family: 'Oswald', sans-serif;
    font-size: 40px;
    color: #45aca3;
    letter-spacing: 1px;
    margin-bottom: 6px;
}
.page-subtitle {
    text-align: center;
    font-family: 'Oswald', sans-serif;
    font-size: 18px;
    color: #45aca3;
    margin-bottom: 24px;
}
.container { max-width: 900px; margin: 0 auto; padding: 0 20px 50px; }
</style>
