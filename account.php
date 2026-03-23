<?php
session_start();
include 'config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'MSWDO') {
    header("Location: login.php");
    exit();
}

$user_id  = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? '';
$role     = $_SESSION['role'] ?? '';

/* Fetch user details */
$stmt = $conn->prepare("
    SELECT u.user_id, u.username, u.barangay, u.created_at, r.role_name
    FROM users u
    JOIN roles r ON u.role_id = r.role_id
    WHERE u.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$success = '';
$error   = '';

/* Handle password change */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current  = $_POST['current_password']  ?? '';
    $new      = $_POST['new_password']      ?? '';
    $confirm  = $_POST['confirm_password']  ?? '';

    if (empty($current) || empty($new) || empty($confirm)) {
        $error = "All fields are required.";
    } elseif (strlen($new) < 8) {
        $error = "New password must be at least 8 characters.";
    } elseif ($new !== $confirm) {
        $error = "New password and confirmation do not match.";
    } else {
        /* Verify current password */
        $stmt = $conn->prepare("SELECT password FROM users WHERE user_id=?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!password_verify($current, $row['password'])) {
            $error = "Current password is incorrect.";
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $upd = $conn->prepare("UPDATE users SET password=? WHERE user_id=?");
            $upd->bind_param("si", $hashed, $user_id);
            $upd->execute();
            $upd->close();
            $success = "Password changed successfully.";
        }
    }
}

$initial  = strtoupper(substr($user['username'] ?? 'A', 0, 1));
$memberSince = !empty($user['created_at']) ? date('F j, Y', strtotime($user['created_at'])) : '—';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Account — AAPS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/bootstrap.min.css">
<link rel="stylesheet" href="css/bootstrap-icons-1.11.0/bootstrap-icons.css">
<link rel="stylesheet" href="css/style.css">
<style>
  body { background: #f4f7fa; font-family: 'DM Sans', sans-serif; }

  .page-header {
    background: linear-gradient(135deg, #0d2137 0%, #1e4a72 100%);
    padding: 28px 28px 24px;
  }

  .page-header h4 {
    font-family: 'Playfair Display', serif;
    font-size: 22px;
    font-weight: 700;
    color: #ffffff;
    margin: 0 0 4px;
  }

  .page-header p { font-size: 12px; color: rgba(255,255,255,0.55); margin: 0; }

  .page-body { padding: 24px; max-width: 800px; }

  .profile-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    overflow: hidden;
    margin-bottom: 20px;
  }

  .profile-banner {
    height: 80px;
    background: linear-gradient(135deg, #0d2137, #1e4a72);
    position: relative;
  }

  .profile-avatar-wrap {
    position: absolute;
    bottom: -36px;
    left: 28px;
  }

  .profile-avatar {
    width: 72px;
    height: 72px;
    border-radius: 50%;
    background: #c8a44a;
    border: 4px solid #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    font-weight: 700;
    color: #0d2137;
    font-family: 'Playfair Display', serif;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
  }

  .profile-info {
    padding: 52px 28px 24px;
  }

  .profile-name {
    font-size: 18px;
    font-weight: 700;
    color: #0d2137;
    margin-bottom: 2px;
    font-family: 'Playfair Display', serif;
  }

  .profile-role {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #c8a44a;
    margin-bottom: 16px;
  }

  .profile-meta {
    display: flex;
    gap: 24px;
    flex-wrap: wrap;
  }

  .meta-item {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12.5px;
    color: #64748b;
  }

  .meta-item i { color: #94a3b8; font-size: 13px; }

  /* Password form card */
  .pw-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    overflow: hidden;
  }

  .pw-card-header {
    padding: 18px 24px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .pw-header-icon {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: rgba(13,33,55,0.08);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    color: #1e4a72;
  }

  .pw-card-header h6 {
    font-size: 14px;
    font-weight: 700;
    color: #0d2137;
    margin: 0;
  }

  .pw-card-header p {
    font-size: 11.5px;
    color: #94a3b8;
    margin: 0;
  }

  .pw-card-body { padding: 24px; }

  .field-group { margin-bottom: 18px; }

  .field-label {
    display: block;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #475569;
    margin-bottom: 6px;
  }

  .pw-input-wrap { position: relative; }

  .pw-input-wrap input {
    width: 100%;
    height: 44px;
    padding: 0 42px 0 14px;
    border: 1.5px solid #e2e8f0;
    border-radius: 8px;
    font-size: 13.5px;
    font-family: 'DM Sans', sans-serif;
    color: #0d2137;
    background: white;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
  }

  .pw-input-wrap input:focus {
    border-color: #1e4a72;
    box-shadow: 0 0 0 3px rgba(30,74,114,0.08);
  }

  .pw-toggle {
    position: absolute;
    right: 0;
    top: 0;
    bottom: 0;
    width: 42px;
    background: none;
    border: none;
    cursor: pointer;
    color: #94a3b8;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: color 0.2s;
  }

  .pw-toggle:hover { color: #0d2137; }

  .pw-hint {
    font-size: 11px;
    color: #94a3b8;
    margin-top: 4px;
  }

  .btn-save {
    height: 44px;
    padding: 0 28px;
    background: linear-gradient(135deg, #163552, #1e4a72);
    border: none;
    border-radius: 8px;
    color: white;
    font-family: 'DM Sans', sans-serif;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: all 0.2s;
    box-shadow: 0 3px 10px rgba(13,33,55,0.2);
  }

  .btn-save:hover {
    transform: translateY(-1px);
    box-shadow: 0 5px 16px rgba(13,33,55,0.28);
  }

  .alert-box {
    padding: 11px 16px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .alert-success { background:#f0fdf4; color:#166534; border: 1px solid #bbf7d0; border-left: 3px solid #22c55e; }
  .alert-error   { background:#fef2f2; color:#991b1b; border: 1px solid #fecaca; border-left: 3px solid #ef4444; }
</style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div class="content">
  <?php include 'includes/topbar.php'; ?>

  <div class="page-header">
    <h4>My Account</h4>
    <p>View your profile and manage your account settings</p>
  </div>

  <div class="page-body">

    <!-- Profile Card -->
    <div class="profile-card">
      <div class="profile-banner">
        <div class="profile-avatar-wrap">
          <div class="profile-avatar"><?= htmlspecialchars($initial) ?></div>
        </div>
      </div>
      <div class="profile-info">
        <div class="profile-name"><?= htmlspecialchars($user['username'] ?? '') ?></div>
        <div class="profile-role"><?= htmlspecialchars($user['role_name'] ?? '') ?></div>
        <div class="profile-meta">
          <div class="meta-item">
            <i class="bi bi-building"></i>
            <span><?php
              if ($user['role_name'] === 'MSWDO') {
                echo 'Municipality of Lidlidda, Ilocos Sur';
              } elseif (!empty($user['barangay'])) {
                echo 'Barangay ' . htmlspecialchars($user['barangay']);
              } else {
                echo 'No barangay assigned';
              }
            ?></span>
          </div>
          <div class="meta-item">
            <i class="bi bi-calendar3"></i>
            <span>Member since <?= $memberSince ?></span>
          </div>
          <div class="meta-item">
            <i class="bi bi-shield-check"></i>
            <span><?= htmlspecialchars($user['role_name'] ?? '') ?> Access</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Change Password -->
    <div class="pw-card">
      <div class="pw-card-header">
        <div class="pw-header-icon"><i class="bi bi-lock"></i></div>
        <div>
          <h6>Change Password</h6>
          <p>Update your account password</p>
        </div>
      </div>
      <div class="pw-card-body">

        <?php if ($success): ?>
        <div class="alert-box alert-success">
          <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert-box alert-error">
          <i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
          <div class="row g-3">

            <div class="col-md-12">
              <div class="field-group">
                <label class="field-label">Current Password</label>
                <div class="pw-input-wrap">
                  <input type="password" name="current_password" id="cur_pw" placeholder="Enter current password" required>
                  <button type="button" class="pw-toggle" onclick="togglePw('cur_pw','eye1')">
                    <i class="bi bi-eye" id="eye1"></i>
                  </button>
                </div>
              </div>
            </div>

            <div class="col-md-6">
              <div class="field-group">
                <label class="field-label">New Password</label>
                <div class="pw-input-wrap">
                  <input type="password" name="new_password" id="new_pw" placeholder="Min. 8 characters" required>
                  <button type="button" class="pw-toggle" onclick="togglePw('new_pw','eye2')">
                    <i class="bi bi-eye" id="eye2"></i>
                  </button>
                </div>
                <div class="pw-hint">Must be at least 8 characters</div>
              </div>
            </div>

            <div class="col-md-6">
              <div class="field-group">
                <label class="field-label">Confirm New Password</label>
                <div class="pw-input-wrap">
                  <input type="password" name="confirm_password" id="con_pw" placeholder="Re-enter new password" required>
                  <button type="button" class="pw-toggle" onclick="togglePw('con_pw','eye3')">
                    <i class="bi bi-eye" id="eye3"></i>
                  </button>
                </div>
              </div>
            </div>

          </div>

          <button type="submit" class="btn-save">
            <i class="bi bi-check-circle"></i> Update Password
          </button>

        </form>
      </div>
    </div>

  </div>
</div>

<script>
function togglePw(inputId, iconId){
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    if (input.type === 'password'){
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>
</body>
</html>
