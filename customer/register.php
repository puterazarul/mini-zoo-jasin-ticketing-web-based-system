<?php
require 'config.php';

$errors = [];
$old = [];

/** Validate + save an uploaded image. Returns filename, null (no file), or false (invalid). */
function save_image($field, $folder, &$errors, $label, $required = false) {
    if (empty($_FILES[$field]['name'])) {
        if ($required) $errors[] = "$label is required.";
        return null;
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK)  { $errors[] = "$label upload failed."; return false; }
    if ($f['size'] > 2 * 1024 * 1024)   { $errors[] = "$label must be under 2MB."; return false; }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) { $errors[] = "$label must be a JPG, PNG or WEBP image."; return false; }

    $dir = __DIR__ . "/uploads/$folder";
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) {
        $errors[] = "Could not save $label."; return false;
    }
    return $name;
}

/** Generate next sequential VARCHAR(10) primary key (e.g., CUS001, CUS002) */
function next_customer_id(mysqli $conn): string {
    $res = $conn->query("SELECT MAX(CAST(SUBSTRING(CUS_ID, 4) AS UNSIGNED)) AS max_num FROM CUSTOMER WHERE CUS_ID LIKE 'CUS%'");
    $row = $res ? $res->fetch_assoc() : null;
    $nextNum = ($row && $row['max_num'] !== null) ? (int)$row['max_num'] + 1 : 1;
    return 'CUS' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) $errors[] = 'Invalid session. Please refresh and try again.';

    $old = [
        'email'       => trim($_POST['email'] ?? ''),
        'full_name'   => trim($_POST['full_name'] ?? ''),
        'gender'      => $_POST['gender'] ?? '',
        'dob'         => $_POST['dob'] ?? '',
        'nationality' => 'Malaysian',
        'phone'       => preg_replace('/^\+?60/', '0', preg_replace('/[\s-]/', '', $_POST['phone'] ?? '')),
        'ic'          => preg_replace('/[\s-]/', '', $_POST['ic_number'] ?? ''),
    ];
    $password = $_POST['password'] ?? '';

    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (strlen($password) < 8)                              $errors[] = 'Password must be at least 8 characters.';
    if ($old['full_name'] === '')                           $errors[] = 'Full name is required.';
    if (!in_array($old['gender'], ['Male', 'Female'], true)) $errors[] = 'Select your gender.';
    $d = DateTime::createFromFormat('Y-m-d', $old['dob']);
    if (!$d || $d->format('Y-m-d') !== $old['dob'] || $d > new DateTime('today')) $errors[] = 'Enter a valid date of birth.';
    // Malaysian mobile: 01X-XXXXXXX (10 digits) or 011/015-XXXXXXXX (11 digits); +60 / 60 prefix accepted
    if (!preg_match('/^01\d{8,9}$/', $old['phone']))        $errors[] = 'Enter a valid Malaysian mobile number (e.g. 012-3456789 or +60123456789).';

    // Malaysian IC (MyKad): 12 digits, first 6 = YYMMDD birth date
    if (!preg_match('/^\d{12}$/', $old['ic'])) {
        $errors[] = 'IC number must be 12 digits without dashes (e.g. 010203041234).';
    } else {
        $yy = (int)substr($old['ic'], 0, 2);
        $mm = (int)substr($old['ic'], 2, 2);
        $dd = (int)substr($old['ic'], 4, 2);
        $year = $yy <= (int)date('y') ? 2000 + $yy : 1900 + $yy;
        if (!checkdate($mm, $dd, $year)) {
            $errors[] = 'IC number is not a valid Malaysian IC (invalid birth date part).';
        } elseif ($d && $d->format('Y-m-d') === $old['dob'] && sprintf('%04d-%02d-%02d', $year, $mm, $dd) !== $old['dob']) {
            $errors[] = 'Date of birth does not match your IC number.';
        }
    }

    if (!$errors) {
        $stmt = $conn->prepare('SELECT 1 FROM CUSTOMER WHERE CUS_EMAIL = ? OR CUS_IC_NUM = ?');
        $stmt->bind_param('ss', $old['email'], $old['ic']);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) $errors[] = 'Email or IC number is already registered.';
    }

    if (!$errors) {
        $profile = save_image('profile_pic', 'profile', $errors, 'Profile picture');
        $icpic   = save_image('ic_pic', 'ic', $errors, 'IC picture', true);
    }

    if (!$errors) {
        $cusId = next_customer_id($conn);
        $hash  = password_hash($password, PASSWORD_DEFAULT);
        $stmt  = $conn->prepare(
            'INSERT INTO CUSTOMER (CUS_ID, CUS_EMAIL, CUS_PASS, CUS_NAME, CUS_GENDER, CUS_DOB, CUS_NATIONALITY, CUS_PHONE_NUM, CUS_IC_NUM, CUS_PROFILE_PIC, CUS_IC_PIC)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->bind_param('sssssssssss',
            $cusId, $old['email'], $hash, $old['full_name'], $old['gender'], $old['dob'],
            $old['nationality'], $old['phone'], $old['ic'], $profile, $icpic);
        $stmt->execute();
        header('Location: login.php?registered=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Create Account | Jasin Mini Zoo</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="page-bg">
<?php include 'partials_nav.php'; ?>

<main class="container">
  <h1 class="page-title">CREATE ACCOUNT</h1>

  <form class="card" method="post" action="register.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <h2 class="center">BECOME A MEMBER NOW!</h2>

    <?php if ($errors): ?>
      <div class="error-box"><ul><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <div class="grid-top">
      <div>
        <div class="row">
          <input type="email" name="email" placeholder="Email" value="<?= e($old['email'] ?? '') ?>" required>
          <input type="password" name="password" placeholder="Password (min 8 chars)" required>
        </div>
        <hr>
        <h3>Your personal information</h3>

        <div class="row">
          <input type="text" name="full_name" placeholder="Full name" value="<?= e($old['full_name'] ?? '') ?>" required>
          <select name="gender" required>
            <option value="">Gender</option>
            <?php foreach (['Male','Female'] as $g): ?>
              <option <?= ($old['gender'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="row">
          <input type="date" name="dob" title="Date of birth" value="<?= e($old['dob'] ?? '') ?>" max="<?= date('Y-m-d') ?>" required>
          <input type="tel" name="phone" placeholder="Phone number (e.g. 012-3456789)" pattern="(\+?60|0)[\s-]?1[\d\s-]{8,12}" inputmode="tel" value="<?= e($old['phone'] ?? '') ?>" required>
        </div>

        <div class="row">
          <input type="text" name="ic_number" placeholder="IC number (e.g. 010203041234)" maxlength="14" inputmode="numeric" value="<?= e($old['ic'] ?? '') ?>" required>
          <label class="upload-btn">Upload IC picture ⬆
            <input type="file" name="ic_pic" accept="image/jpeg,image/png,image/webp" hidden>
          </label>
        </div>
      </div>

      <div class="avatar-box">
        <img id="avatar" src="assets/default_avatar.svg" alt="Profile preview">
        <label class="upload-btn small">Upload profile picture ⬆
          <input type="file" name="profile_pic" id="profile_pic" accept="image/jpeg,image/png,image/webp" hidden>
        </label>
      </div>
    </div>

    <button type="submit" class="btn-brown">Create an account</button>
  </form>
</main>

<script>
// live preview of the chosen profile picture
document.getElementById('profile_pic').addEventListener('change', function () {
  if (this.files[0]) document.getElementById('avatar').src = URL.createObjectURL(this.files[0]);
});
</script>
</body>
</html>