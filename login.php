<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AAPS — Automated Ayuda Prioritization System</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/bootstrap-icons-1.11.0/bootstrap-icons.css">
<style>
  :root {
    --navy:      #0d2137;
    --navy-mid:  #163552;
    --navy-light:#1e4a72;
    --gold:      #c8a44a;
    --gold-light:#e8c870;
    --white:     #ffffff;
    --off-white: #f5f7fa;
    --text-muted:#8fa3b8;
    --danger:    #e05252;
  }

  *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

  body {
    min-height: 100vh;
    display: flex;
    font-family: 'DM Sans', sans-serif;
    background: var(--navy);
    overflow: hidden;
  }

  /* ── LEFT PANEL ── */
  .left-panel {
    width: 55%;
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: flex-start;
    padding: 60px 64px;
    overflow: hidden;
  }

  /* Layered background */
  .left-panel::before {
    content: '';
    position: absolute;
    inset: 0;
    background:
      radial-gradient(ellipse 80% 60% at 20% 50%, rgba(30,74,114,0.9) 0%, transparent 70%),
      radial-gradient(ellipse 60% 80% at 80% 20%, rgba(200,164,74,0.12) 0%, transparent 60%),
      linear-gradient(135deg, #0d2137 0%, #163552 50%, #0d2137 100%);
    z-index: 0;
  }

  /* Geometric grid overlay */
  .left-panel::after {
    content: '';
    position: absolute;
    inset: 0;
    background-image:
      linear-gradient(rgba(200,164,74,0.06) 1px, transparent 1px),
      linear-gradient(90deg, rgba(200,164,74,0.06) 1px, transparent 1px);
    background-size: 48px 48px;
    z-index: 0;
  }

  .left-content {
    position: relative;
    z-index: 1;
    animation: fadeSlideUp 0.9s cubic-bezier(0.22,1,0.36,1) both;
  }

  /* Logos row */
  .logos-row {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 48px;
    animation: fadeSlideUp 0.9s 0.1s cubic-bezier(0.22,1,0.36,1) both;
  }
  .mswdo_logo {
    height: 50px;
    object-fit: contain;
    filter: drop-shadow(0 2px 8px rgba(0,0,0,0.4));
  }
  .aaps_logo {
    height: 100px;
    object-fit: contain;
    filter: drop-shadow(0 2px 8px rgba(200,164,74,0.6));
  }

  .logo-divider {
    width: 1px;
    height: 36px;
    background: rgba(200,164,74,0.35);
  }

  /* Gold accent bar */
  .accent-bar {
    width: 56px;
    height: 3px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light));
    border-radius: 2px;
    margin-bottom: 20px;
    animation: expandWidth 0.8s 0.4s cubic-bezier(0.22,1,0.36,1) both;
  }

  .system-label {
    font-family: 'DM Sans', sans-serif;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 3px;
    text-transform: uppercase;
    color: var(--gold);
    margin-bottom: 16px;
    animation: fadeSlideUp 0.9s 0.2s cubic-bezier(0.22,1,0.36,1) both;
  }

  .system-name {
    font-family: 'Playfair Display', serif;
    font-size: 46px;
    font-weight: 700;
    color: var(--white);
    line-height: 1.1;
    margin-bottom: 10px;
    animation: fadeSlideUp 0.9s 0.3s cubic-bezier(0.22,1,0.36,1) both;
  }

  .system-name span {
    color: var(--gold-light);
  }

  .system-full {
    font-size: 13px;
    font-weight: 400;
    color: var(--text-muted);
    line-height: 1.6;
    max-width: 340px;
    margin-bottom: 48px;
    animation: fadeSlideUp 0.9s 0.35s cubic-bezier(0.22,1,0.36,1) both;
  }

  /* Office tag */
  .office-tag {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(200,164,74,0.1);
    border: 1px solid rgba(200,164,74,0.25);
    border-radius: 40px;
    padding: 8px 18px;
    animation: fadeSlideUp 0.9s 0.45s cubic-bezier(0.22,1,0.36,1) both;
  }

  .office-tag .dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: var(--gold);
    box-shadow: 0 0 8px var(--gold);
    animation: pulse 2s infinite;
  }

  .office-tag span {
    font-size: 11px;
    font-weight: 500;
    color: var(--gold-light);
    letter-spacing: 0.5px;
  }

  /* Decorative circle */
  .deco-circle {
    position: absolute;
    right: -120px;
    top: 50%;
    transform: translateY(-50%);
    width: 500px;
    height: 500px;
    border-radius: 50%;
    border: 1px solid rgba(200,164,74,0.08);
    z-index: 0;
  }
  .deco-circle::before {
    content: '';
    position: absolute;
    inset: 40px;
    border-radius: 50%;
    border: 1px solid rgba(200,164,74,0.06);
  }
  .deco-circle::after {
    content: '';
    position: absolute;
    inset: 80px;
    border-radius: 50%;
    border: 1px solid rgba(200,164,74,0.04);
  }

  /* ── RIGHT PANEL ── */
  .right-panel {
    width: 45%;
    background: var(--off-white);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    padding: 60px 48px;
    position: relative;
    animation: fadeIn 0.8s 0.2s both;
  }

  /* Subtle top accent */
  .right-panel::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--navy-light), var(--gold), var(--navy-light));
  }

  .form-wrapper {
    width: 100%;
    max-width: 340px;
  }

  .form-header {
    margin-bottom: 36px;
  }

  .form-header .welcome {
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 2.5px;
    text-transform: uppercase;
    color: var(--navy-light);
    margin-bottom: 8px;
  }

  .form-header h2 {
    font-family: 'Playfair Display', serif;
    font-size: 30px;
    font-weight: 700;
    color: var(--navy);
    line-height: 1.2;
  }

  .form-header p {
    font-size: 13px;
    color: #6b7f93;
    margin-top: 6px;
  }

  /* Error alert */
  .error-alert {
    background: #fef2f2;
    border: 1px solid #fecaca;
    border-left: 3px solid var(--danger);
    border-radius: 6px;
    padding: 10px 14px;
    font-size: 12.5px;
    color: #b91c1c;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
    animation: shake 0.4s cubic-bezier(0.36,0.07,0.19,0.97);
  }

  /* Form fields */
  .field-group {
    margin-bottom: 18px;
  }

  .field-group label {
    display: block;
    font-size: 11.5px;
    font-weight: 600;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    color: var(--navy);
    margin-bottom: 7px;
  }

  .input-wrap {
    position: relative;
  }

  .input-wrap i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 14px;
    pointer-events: none;
    transition: color 0.2s;
  }

  .input-wrap input {
    width: 100%;
    height: 46px;
    padding: 0 42px 0 40px;
    border: 1.5px solid #dde4ed;
    border-radius: 8px;
    background: white;
    font-family: 'DM Sans', sans-serif;
    font-size: 13.5px;
    color: var(--navy);
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
  }

  .input-wrap input:focus {
    border-color: var(--navy-light);
    box-shadow: 0 0 0 3px rgba(30,74,114,0.08);
  }

  .input-wrap input:focus + i,
  .input-wrap input:focus ~ i {
    color: var(--navy-light);
  }

  /* show/hide password toggle */
  .toggle-pw {
    position: absolute;
    right: 0;
    top: 0;
    bottom: 0;
    width: 42px;
    background: none;
    border: none;
    border-left: none;
    padding: 0;
    cursor: pointer;
    color: #94a3b8;
    font-size: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: color 0.2s;
    z-index: 2;
    border-radius: 0 8px 8px 0;
  }
  .toggle-pw:hover { color: var(--navy); }

  /* Login button */
  .btn-login {
    width: 100%;
    height: 48px;
    background: linear-gradient(135deg, var(--navy-mid), var(--navy-light));
    border: none;
    border-radius: 8px;
    color: white;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    font-weight: 600;
    letter-spacing: 0.5px;
    cursor: pointer;
    margin-top: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: transform 0.15s, box-shadow 0.2s, background 0.2s;
    box-shadow: 0 4px 14px rgba(13,33,55,0.25);
  }

  .btn-login:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 20px rgba(13,33,55,0.35);
    background: linear-gradient(135deg, var(--navy-light), #2565a0);
  }

  .btn-login:active { transform: translateY(0); }

  /* Divider */
  .form-divider {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 24px 0 0;
  }

  .form-divider span {
    flex: 1;
    height: 1px;
    background: #dde4ed;
  }

  .form-divider p {
    font-size: 11px;
    color: #94a3b8;
    white-space: nowrap;
  }

  /* Footer note */
  .form-footer {
    margin-top: 28px;
    text-align: center;
    font-size: 11px;
    color: #94a3b8;
    line-height: 1.6;
  }

  .form-footer strong { color: var(--navy); }

  /* ── ANIMATIONS ── */
  @keyframes fadeSlideUp {
    from { opacity:0; transform:translateY(18px); }
    to   { opacity:1; transform:translateY(0); }
  }

  @keyframes fadeIn {
    from { opacity:0; }
    to   { opacity:1; }
  }

  @keyframes expandWidth {
    from { width:0; opacity:0; }
    to   { width:56px; opacity:1; }
  }

  @keyframes pulse {
    0%,100% { opacity:1; box-shadow:0 0 8px var(--gold); }
    50%      { opacity:0.6; box-shadow:0 0 14px var(--gold); }
  }

  @keyframes shake {
    0%,100% { transform:translateX(0); }
    20%     { transform:translateX(-6px); }
    40%     { transform:translateX(6px); }
    60%     { transform:translateX(-4px); }
    80%     { transform:translateX(4px); }
  }

  /* ── RESPONSIVE ── */
  @media (max-width: 768px) {
    body { flex-direction: column; overflow: auto; }
    .left-panel { width:100%; padding:40px 32px 32px; min-height:auto; }
    .system-name { font-size:32px; }
    .right-panel { width:100%; padding:40px 24px; }
    .deco-circle { display:none; }
  }
</style>
</head>
<body>

  <!-- LEFT PANEL -->
  <div class="left-panel">
    <div class="deco-circle"></div>

    <div class="left-content">

      <!-- Logos -->
      <div class="logos-row">
        <img src="assets/img/AAPS LOGO.png" alt="AAPS Logo" class="aaps_logo">
        <div class="logo-divider"></div>
        <img src="assets/img/mswdo_lidlidda_logo.png" alt="MSWDO" class="mswdo_logo">
      </div>

      <div class="system-label">Government Information System</div>
      <div class="accent-bar"></div>

      <div class="system-name">
        Automated <span>Ayuda</span><br>Prioritization<br>System
      </div>

      <p class="system-full">
        A digital platform for the Municipal Social Welfare and Development Office to manage, assess, and prioritize assistance for qualified beneficiaries.
      </p>

      <div class="office-tag">
        <div class="dot"></div>
        <span>MSWDO — Municipality of Lidlidda, Ilocos Sur</span>
      </div>

    </div>
  </div>

  <!-- RIGHT PANEL -->
  <div class="right-panel">
    <div class="form-wrapper">

      <div class="form-header">
        <div class="welcome">Secure Access</div>
        <h2>Sign in to<br>your account</h2>
        <p>Enter your credentials to continue.</p>
      </div>

      <?php if (isset($_SESSION['error'])): ?>
      <div class="error-alert">
        <i class="bi bi-exclamation-circle-fill"></i>
        <?= htmlspecialchars($_SESSION['error']) ?>
      </div>
      <?php unset($_SESSION['error']); endif; ?>

      <form action="auth.php" method="POST" autocomplete="off">

        <div class="field-group">
          <label>Username</label>
          <div class="input-wrap">
            <i class="bi bi-person"></i>
            <input type="text" name="username" placeholder="Enter your username" required autofocus>
          </div>
        </div>

        <div class="field-group">
          <label>Password</label>
          <div class="input-wrap">
            <i class="bi bi-lock"></i>
            <input type="password" name="password" id="passwordInput" placeholder="Enter your password" required>
            <button type="button" class="toggle-pw" onclick="togglePassword()" id="toggleBtn">
              <i class="bi bi-eye" id="eyeIcon"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn-login">
          <i class="bi bi-box-arrow-in-right"></i>
          Sign In
        </button>

      </form>

      <div class="form-divider">
        <span></span>
        <p>Municipal Government of Lidlidda</p>
        <span></span>
      </div>

      <div class="form-footer">
        For access issues, contact your<br>
        <strong>System Administrator</strong>
      </div>

    </div>
  </div>

<script>
function togglePassword(){
    const input = document.getElementById('passwordInput');
    const icon  = document.getElementById('eyeIcon');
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
