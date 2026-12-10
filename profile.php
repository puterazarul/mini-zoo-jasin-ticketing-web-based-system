<?php
require 'config.php';
require_login();

$cusId = $_SESSION['CUS_ID'] ?? $_SESSION['user_id'] ?? '';
$errors = [];
$success = '';

/** Helper to resolve stored filename or relative path */
function resolve_upload_path(?string $file, string $folder): string {
    if (!$file) return '';
    return str_starts_with($file, 'uploads/') ? $file : "uploads/$folder/$file";
}

/** Validate and save uploaded profile or IC image */
function save_profile_upload(string $field, string $folder, array &$errors, string $label): ?string {
    if (empty($_FILES[$field]['name'])) {
        return null;
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "$label upload failed.";
        return null;
    }
    if ($f['size'] > 2 * 1024 * 1024) {
        $errors[] = "$label must be under 2MB.";
        return null;
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) {
        $errors[] = "$label must be a JPG, PNG, or WEBP image.";
        return null;
    }

    $dir = __DIR__ . "/uploads/$folder";
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], "$dir/$filename")) {
        $errors[] = "Could not save $label.";
        return null;
    }
    return $filename;
}

// Fetch current customer data
$stmt = $conn->prepare(
    'SELECT CUS_ID, CUS_EMAIL, CUS_NAME, CUS_GENDER, CUS_DOB, CUS_NATIONALITY, CUS_PHONE_NUM, CUS_IC_NUM, CUS_PROFILE_PIC, CUS_IC_PIC, CUS_PASS
     FROM CUSTOMER
     WHERE CUS_ID = ?'
);
$stmt->bind_param('s', $cusId);
$stmt->execute();
$u = $stmt->get_result()->fetch_assoc();

if (!$u) {
    header('Location: logout.php');
    exit;
}

$isEditing = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isEditing = true;

    if (!csrf_check()) {
        $errors[] = 'Invalid session. Please refresh and try again.';
    }

    $fullName    = trim($_POST['full_name'] ?? '');
    $nationality = trim($_POST['nationality'] ?? 'Malaysian');
    $gender      = trim($_POST['gender'] ?? '');
    $phone       = preg_replace('/^\+?60/', '0', preg_replace('/[\s-]/', '', $_POST['phone'] ?? ''));
    $email       = trim($_POST['email'] ?? '');
    $newPassword = $_POST['password'] ?? '';

    if ($fullName === '') {
        $errors[] = 'Full name is required.';
    }
    if (!in_array($gender, ['Male', 'Female'], true)) {
        $errors[] = 'Please select a valid gender.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($nationality === 'Malaysian' && !preg_match('/^01\d{8,9}$/', $phone)) {
        $errors[] = 'Enter a valid Malaysian mobile number (e.g. 012-3456789).';
    } elseif ($phone === '') {
        $errors[] = 'Phone number is required.';
    }
    if ($newPassword !== '' && strlen($newPassword) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    }

    // Check duplicate email on other customer accounts
    if (!$errors) {
        $chk = $conn->prepare('SELECT 1 FROM CUSTOMER WHERE CUS_EMAIL = ? AND CUS_ID <> ?');
        $chk->bind_param('ss', $email, $cusId);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $errors[] = 'That email address is already used by another account.';
        }
    }

    $newProfilePic = null;
    $newIcPic      = null;
    if (!$errors) {
        $newProfilePic = save_profile_upload('profile_pic', 'profile', $errors, 'Profile picture');
        $newIcPic      = save_profile_upload('ic_pic', 'ic', $errors, 'IC picture');
    }

    if (!$errors) {
        $profileToSave = $newProfilePic ?? $u['CUS_PROFILE_PIC'];
        $icToSave      = $newIcPic ?? $u['CUS_IC_PIC'];
        $passToSave    = ($newPassword !== '') ? password_hash($newPassword, PASSWORD_DEFAULT) : $u['CUS_PASS'];

        $upd = $conn->prepare(
            'UPDATE CUSTOMER
             SET CUS_NAME = ?, CUS_NATIONALITY = ?, CUS_GENDER = ?, CUS_PHONE_NUM = ?, CUS_EMAIL = ?, CUS_PASS = ?, CUS_PROFILE_PIC = ?, CUS_IC_PIC = ?
             WHERE CUS_ID = ?'
        );
        $upd->bind_param(
            'sssssssss',
            $fullName,
            $nationality,
            $gender,
            $phone,
            $email,
            $passToSave,
            $profileToSave,
            $icToSave,
            $cusId
        );
        $upd->execute();

        // Update session name & refresh user array
        $_SESSION['CUS_NAME'] = $fullName;
        $_SESSION['name']     = $fullName;

        $u['CUS_NAME']        = $fullName;
        $u['CUS_NATIONALITY'] = $nationality;
        $u['CUS_GENDER']      = $gender;
        $u['CUS_PHONE_NUM']   = $phone;
        $u['CUS_EMAIL']       = $email;
        $u['CUS_PROFILE_PIC'] = $profileToSave;
        $u['CUS_IC_PIC']      = $icToSave;

        $isEditing = false;
        $success = 'Profile updated successfully!';
    }
}

$avatarSrc = !empty($u['CUS_PROFILE_PIC'])
    ? resolve_upload_path($u['CUS_PROFILE_PIC'], 'profile')
    : 'assets/default_avatar.svg';

$icSrc = !empty($u['CUS_IC_PIC'])
    ? resolve_upload_path($u['CUS_IC_PIC'], 'ic')
    : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>User Profile | Jasin Mini Zoo</title>
<link rel="stylesheet" href="style.css">
<style>
  .profile-wrapper {
    max-width: 960px;
    margin: 0 auto 50px;
    padding: 0 16px;
  }
  .profile-panel {
    background: #fff;
    border-radius: 12px;
    padding: 28px 34px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
    display: grid;
    grid-template-columns: 230px 1fr;
    gap: 36px;
    align-items: start;
  }
  /* Left Sidebar Column */
  .profile-left {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 360px;
  }
  .avatar-card {
    background: #f2f6fa;
    border-radius: 10px;
    padding: 22px 16px;
    text-align: center;
  }
  .avatar-circle-wrap {
    position: relative;
    width: 126px;
    height: 126px;
    margin: 0 auto 14px;
  }
  .avatar-circle-wrap img {
    width: 126px;
    height: 126px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid #fff;
    background: #e2e8f0;
  }
  .avatar-pencil-btn {
    position: absolute;
    top: 4px;
    right: 4px;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #fff;
    border: 1px solid #cbd5e1;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 1px 4px rgba(0,0,0,0.12);
    font-size: 14px;
    color: #475569;
  }
  .avatar-card h3 {
    color: #4c8c8a;
    font-size: 20px;
    margin: 0 0 4px;
  }
  .avatar-card p {
    color: #7c8794;
    font-size: 12px;
    margin: 0;
    word-break: break-all;
  }
  .ic-action-row {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 14px;
  }
  .ic-mini-btn {
    background: #fff;
    border: 1px solid #999;
    border-radius: 4px;
    padding: 5px 8px;
    font-size: 12px;
    color: #333;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
  }
  .ic-mini-btn:hover { background: #f3f4f6; }
  .logout-link-btn {
    margin-top: 38px;
    background: none;
    border: none;
    color: #e63946;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 4px 0;
  }
  .logout-link-btn:hover { text-decoration: underline; }

  /* Right Form Column */
  .profile-right-header {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 8px;
  }
  .edit-mode-btn {
    background: none;
    border: none;
    color: #6b7280;
    font-size: 14px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 8px;
    border-radius: 6px;
  }
  .edit-mode-btn:hover, .edit-mode-btn.active {
    color: #2b6cb0;
    background: #edf2f7;
    font-weight: 600;
  }
  .field-row {
    display: grid;
    grid-template-columns: 150px 1fr;
    align-items: center;
    padding: 14px 0;
    border-bottom: 1px solid #d9d9d9;
    gap: 14px;
  }
  .field-row:last-of-type {
    border-bottom: none;
  }
  .field-row label {
    font-size: 13px;
    color: #333;
    font-weight: 500;
  }
  .field-controls {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
  }
  .profile-input {
    width: 100%;
    max-width: 280px;
    padding: 8px 12px;
    border: 1px solid #999;
    border-radius: 5px;
    font-size: 14px;
    color: #222;
    background: #fff;
  }
  .profile-input[readonly],
  .profile-input:disabled {
    background: #fafafa;
    color: #444;
    border-color: #b5b5b5;
  }
  .profile-select {
    width: auto;
    min-width: 105px;
  }
  .show-pass-label {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    color: #444;
    cursor: pointer;
  }
  .show-pass-label input {
    width: auto;
    margin: 0;
  }
  .save-actions {
    margin-top: 20px;
    display: <?= $isEditing ? 'flex' : 'none' ?>;
    justify-content: flex-end;
    gap: 10px;
  }
  .btn-save {
    background: #5a827a;
    color: #fff;
    border: none;
    border-radius: 6px;
    padding: 9px 22px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
  }
  .btn-cancel-edit {
    background: #e5e7eb;
    color: #333;
    border: none;
    border-radius: 6px;
    padding: 9px 18px;
    font-size: 14px;
    text-decoration: none;
    display: inline-block;
  }
  .alert-banner {
    padding: 10px 14px;
    border-radius: 6px;
    margin-bottom: 16px;
    font-size: 13px;
  }
  .alert-success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
  .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

  /* Modals (Log Out & Check IC Picture) */
  .modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.35);
    align-items: center;
    justify-content: center;
    z-index: 9999;
  }
  .modal-card {
    background: #fff;
    border-radius: 10px;
    padding: 26px 32px;
    width: 340px;
    max-width: 92vw;
    text-align: center;
    box-shadow: 0 10px 28px rgba(0, 0, 0, 0.2);
  }
  .modal-logout-title {
    color: #e63946;
    font-size: 15px;
    font-weight: 700;
    margin: 8px 0 6px;
  }
  .modal-logout-text {
    font-size: 13px;
    color: #333;
    margin-bottom: 18px;
  }
  .modal-logout-confirm {
    display: block;
    width: 100%;
    background: #e27878;
    color: #fff;
    text-decoration: none;
    padding: 10px;
    border-radius: 6px;
    font-weight: 700;
    font-size: 14px;
    margin-bottom: 12px;
  }
  .modal-logout-confirm:hover { background: #d65f5f; }
  .modal-dismiss {
    background: none;
    border: none;
    color: #777;
    font-weight: 700;
    font-size: 14px;
    cursor: pointer;
  }
  @media (max-width: 740px) {
    .profile-panel { grid-template-columns: 1fr; }
    .profile-left { min-height: auto; }
    .field-row { grid-template-columns: 1fr; gap: 6px; }
  }
</style>
</head>
<body class="page-bg">
<?php include 'partials_nav.php'; ?>

<main class="profile-wrapper">
  <h1 class="page-title">USER PROFILE</h1>

  <?php if ($success): ?>
    <div class="alert-banner alert-success"><?= e($success) ?></div>
  <?php endif; ?>

  <?php if ($errors): ?>
    <div class="alert-banner alert-error">
      <ul style="margin:0; padding-left:18px;">
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" action="profile.php" enctype="multipart/form-data" class="profile-panel" id="profileForm">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <!-- Left Column -->
    <div class="profile-left">
      <div>
        <div class="avatar-card">
          <div class="avatar-circle-wrap">
            <img id="avatarPreview" src="<?= e($avatarSrc) ?>" alt="Profile Picture">
            <label class="avatar-pencil-btn" title="Change profile picture" onclick="enableEditMode()">
              &#9998;
              <input type="file" name="profile_pic" id="profilePicInput" accept="image/jpeg,image/png,image/webp" hidden>
            </label>
          </div>
          <h3><?= e($u['CUS_NAME'] ?? '') ?></h3>
          <p><?= e($u['CUS_EMAIL'] ?? '') ?></p>
        </div>

        <div class="ic-action-row">
          <span class="ic-mini-btn" style="cursor:default;">&#128179;</span>
          <button type="button" class="ic-mini-btn" onclick="openModal('icModal')">Check IC picture</button>
          <label class="ic-mini-btn" title="Upload new IC picture" onclick="enableEditMode()">
            &#8679;
            <input type="file" name="ic_pic" id="icPicInput" accept="image/jpeg,image/png,image/webp" hidden>
          </label>
        </div>
        <small id="icSelectedNote" style="display:block; margin-top:6px; color:#2b6cb0; font-size:11px;"></small>
      </div>

      <div>
        <button type="button" class="logout-link-btn" onclick="openModal('logoutModal')">
          &#10162; Log Out
        </button>
      </div>
    </div>

    <!-- Right Column -->
    <div class="profile-right">
      <div class="profile-right-header">
        <button type="button" class="edit-mode-btn <?= $isEditing ? 'active' : '' ?>" id="editToggleBtn" onclick="enableEditMode()">
          &#9998; Edit
        </button>
      </div>

      <div class="field-row">
        <label for="full_name">Full name</label>
        <div class="field-controls">
          <input type="text" id="full_name" name="full_name" class="profile-input editable-field"
                 value="<?= e($u['CUS_NAME'] ?? '') ?>" <?= $isEditing ? '' : 'readonly' ?> required>
        </div>
      </div>

      <div class="field-row">
        <label for="nationality">Nationality</label>
        <div class="field-controls">
          <select id="nationality" name="nationality" class="profile-input editable-select" <?= $isEditing ? '' : 'disabled' ?>>
            <option value="Malaysian" <?= ($u['CUS_NATIONALITY'] ?? '') === 'Malaysian' ? 'selected' : '' ?>>Malaysian</option>
            <option value="Non-Malaysian" <?= ($u['CUS_NATIONALITY'] ?? '') === 'Non-Malaysian' ? 'selected' : '' ?>>Non-Malaysian</option>
          </select>

          <select id="gender" name="gender" class="profile-input profile-select editable-select" <?= $isEditing ? '' : 'disabled' ?>>
            <option value="Male" <?= ($u['CUS_GENDER'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
            <option value="Female" <?= ($u['CUS_GENDER'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
          </select>
        </div>
      </div>

      <div class="field-row">
        <label for="phone">Phone number</label>
        <div class="field-controls">
          <input type="tel" id="phone" name="phone" class="profile-input editable-field"
                 value="<?= e($u['CUS_PHONE_NUM'] ?? '') ?>" <?= $isEditing ? '' : 'readonly' ?> required>
        </div>
      </div>

      <div class="field-row">
        <label for="email">Email</label>
        <div class="field-controls">
          <input type="email" id="email" name="email" class="profile-input editable-field"
                 value="<?= e($u['CUS_EMAIL'] ?? '') ?>" <?= $isEditing ? '' : 'readonly' ?> required>
        </div>
      </div>

      <div class="field-row">
        <label for="password">Password</label>
        <div class="field-controls">
          <input type="password" id="password" name="password" class="profile-input editable-field"
                 placeholder="<?= $isEditing ? 'Leave blank to keep current password' : '••••••••••••' ?>"
                 <?= $isEditing ? '' : 'readonly' ?>>
          <label class="show-pass-label">
            <input type="checkbox" id="showPassCheck" onclick="togglePasswordVisibility()"> Show password
          </label>
        </div>
      </div>

      <div class="save-actions" id="saveActions">
        <a href="profile.php" class="btn-cancel-edit">Cancel</a>
        <button type="submit" class="btn-save">Save Changes</button>
      </div>
    </div>
  </form>
</main>

<!-- Check IC Picture Modal -->
<div class="modal-overlay" id="icModal" onclick="if(event.target===this) closeModal('icModal')">
  <div class="modal-card" style="width: 440px;">
    <h3 style="margin:0 0 12px; color:#333; font-size:16px;">IC Picture</h3>
    <?php if ($icSrc): ?>
      <img src="<?= e($icSrc) ?>" alt="Customer IC Picture" style="max-width:100%; max-height:280px; border-radius:6px; border:1px solid #ccc; margin-bottom:14px;">
    <?php else: ?>
      <p style="color:#666; font-size:13px; margin:20px 0;">No IC picture uploaded yet.</p>
    <?php endif; ?>
    <div>
      <button type="button" class="modal-dismiss" onclick="closeModal('icModal')">Close</button>
    </div>
  </div>
</div>

<!-- Log Out Confirmation Modal -->
<div class="modal-overlay" id="logoutModal" onclick="if(event.target===this) closeModal('logoutModal')">
  <div class="modal-card">
    <div style="color:#e63946; font-size:28px; line-height:1;">&#10162;</div>
    <div class="modal-logout-title">Log Out</div>
    <p class="modal-logout-text">Are you sure want to log out?</p>
    <a href="logout.php" class="modal-logout-confirm">Log Out</a>
    <button type="button" class="modal-dismiss" onclick="closeModal('logoutModal')">Cancel</button>
  </div>
</div>

<script>
function enableEditMode() {
  document.querySelectorAll('.editable-field').forEach(el => {
    el.removeAttribute('readonly');
  });
  document.querySelectorAll('.editable-select').forEach(el => {
    el.removeAttribute('disabled');
  });
  const passInput = document.getElementById('password');
  passInput.placeholder = 'Enter new password (optional)';
  document.getElementById('saveActions').style.display = 'flex';
  document.getElementById('editToggleBtn').classList.add('active');
}

function togglePasswordVisibility() {
  const passInput = document.getElementById('password');
  passInput.type = passInput.type === 'password' ? 'text' : 'password';
}

function openModal(id) {
  document.getElementById(id).style.display = 'flex';
}

function closeModal(id) {
  document.getElementById(id).style.display = 'none';
}

document.getElementById('profilePicInput').addEventListener('change', function () {
  if (this.files && this.files[0]) {
    enableEditMode();
    document.getElementById('avatarPreview').src = URL.createObjectURL(this.files[0]);
  }
});

document.getElementById('icPicInput').addEventListener('change', function () {
  if (this.files && this.files[0]) {
    enableEditMode();
    document.getElementById('icSelectedNote').textContent = 'Selected IC: ' + this.files[0].name;
  }
});
</script>
</body>
</html>