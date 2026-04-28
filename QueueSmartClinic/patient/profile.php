<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'patient') {
    header('Location: ../auth/login.php');
    exit();
}

if (!isset($_SESSION['patient_name'])) {
    $_SESSION['patient_name'] = $_SESSION['full_name'] ?? 'Jovannah Reyes';
}
if (!isset($_SESSION['patient_email'])) {
    $_SESSION['patient_email'] = $_SESSION['email'] ?? '';
}
if (!isset($_SESSION['patient_phone'])) {
    $_SESSION['patient_phone'] = $_SESSION['phone'] ?? '09911940205';
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_full_name = trim($_POST['full_name'] ?? '');
    $new_email = trim($_POST['email'] ?? '');
    $new_mobile = trim($_POST['mobile'] ?? '');

    $current_full_name = trim($_SESSION['patient_name'] ?? '');
    $current_email = trim($_SESSION['patient_email'] ?? '');
    $current_mobile = trim($_SESSION['patient_phone'] ?? '');

    if ($new_full_name === '' || $new_mobile === '') {
        $error = 'Full name and mobile number are required.';
    } elseif (
        $new_full_name === $current_full_name &&
        $new_email === $current_email &&
        $new_mobile === $current_mobile
    ) {
        $error = 'No changes were made to your profile.';
    } else {
        $_SESSION['patient_name'] = $new_full_name;
        $_SESSION['full_name'] = $new_full_name;
        $_SESSION['patient_email'] = $new_email;
        $_SESSION['email'] = $new_email;
        $_SESSION['patient_phone'] = $new_mobile;
        $_SESSION['phone'] = $new_mobile;

        header('Location: profile.php?updated=1');
        exit();
    }
}

$full_name = $_SESSION['patient_name'];
$email = $_SESSION['patient_email'];
$mobile = $_SESSION['patient_phone'];

$patient_name = $full_name;
$patient_email = $email;
$active = 'profile';
$canQueue = $canQueue ?? false;

if (isset($_GET['updated'])) {
    $success = 'Profile updated successfully.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Patient Profile | QueueSmart Clinic</title>

<script src="https://unpkg.com/lucide@latest"></script>

<style>
*{
  margin:0;
  padding:0;
  box-sizing:border-box;
  font-family:"Inter","Segoe UI",Tahoma,Geneva,Verdana,sans-serif;
}

:root{
  --bg:#eef4ff;
  --bg2:#f8fbff;
  --panel:rgba(255,255,255,0.92);
  --panel-soft:#f8fbff;
  --text:#0f172a;
  --muted:#64748b;
  --line:#dbeafe;
  --primary:#2563eb;
  --primary2:#3b82f6;
  --primary-soft:#eff6ff;
  --success:#166534;
  --success-soft:#dcfce7;
  --danger:#b91c1c;
  --danger-soft:#fee2e2;
  --shadow:0 18px 45px rgba(37,99,235,0.10);
  --shadow-soft:0 10px 25px rgba(15,23,42,0.06);
}

body{
  min-height:100vh;
  color:var(--text);
  background:
    radial-gradient(circle at top left, rgba(37,99,235,0.12), transparent 22%),
    radial-gradient(circle at top right, rgba(59,130,246,0.10), transparent 20%),
    linear-gradient(180deg, var(--bg) 0%, var(--bg2) 100%);
}

.app{
  display:grid;
  grid-template-columns:290px 1fr;
  min-height:100vh;
}

/* SIDEBAR SAME AS DASHBOARD */
.sidebar{
  position:relative;
  z-index:100;
  background:linear-gradient(180deg, rgba(15,23,42,0.98), rgba(30,41,59,0.98));
  color:#fff;
  padding:26px 20px;
  box-shadow:6px 0 30px rgba(15,23,42,0.18);
  display:flex;
  flex-direction:column;
  gap:22px;
}

.brand-box{
  padding:14px 14px 8px;
}

.brand-box h2{
  font-size:38px;
  line-height:0.95;
  font-weight:900;
  letter-spacing:-1.8px;
  color:#fff;
}

.brand-box p{
  margin-top:10px;
  color:#cbd5e1;
  font-size:14px;
}

.patient-card{
  background:rgba(255,255,255,0.08);
  border:1px solid rgba(255,255,255,0.10);
  border-radius:22px;
  padding:16px;
  backdrop-filter:blur(8px);
}

.patient-card .avatar{
  width:52px;
  height:52px;
  border-radius:50%;
  display:inline-flex;
  align-items:center;
  justify-content:center;
  background:linear-gradient(135deg,var(--primary),var(--primary2));
  color:white;
  font-size:18px;
  font-weight:800;
  margin-bottom:12px;
  box-shadow:0 10px 20px rgba(37,99,235,0.28);
}

.patient-card strong{
  display:block;
  font-size:15px;
  color:#fff;
  margin-bottom:4px;
}

.patient-card span{
  display:block;
  font-size:13px;
  color:#cbd5e1;
  line-height:1.5;
  word-break:break-word;
}

.menu-title{
  font-size:12px;
  font-weight:800;
  text-transform:uppercase;
  letter-spacing:1.2px;
  color:#94a3b8;
  padding:0 12px;
  margin-top:4px;
}

.nav{
  display:flex;
  flex-direction:column;
  gap:10px;
  position:relative;
  z-index:120;
}

.nav a{
  display:flex;
  align-items:center;
  gap:12px;
  padding:14px 16px;
  border-radius:18px;
  color:#e2e8f0;
  text-decoration:none;
  font-weight:600;
  font-size:15px;
  transition:all 0.2s ease;
  border:1px solid transparent;
  position:relative;
  z-index:130;
  pointer-events:auto;
  cursor:pointer;
}

.nav a:hover{
  background:rgba(255,255,255,0.08);
  border-color:rgba(255,255,255,0.08);
  color:#ffffff;
  transform:translateX(4px);
}

.nav a.active{
  background:linear-gradient(135deg,var(--primary),var(--primary2));
  color:#ffffff;
  box-shadow:0 12px 24px rgba(37,99,235,0.26);
}

.nav a.disabled{
  opacity:0.45;
  pointer-events:none;
}

.nav-icon{
  width:20px;
  height:20px;
  display:inline-flex;
  align-items:center;
  justify-content:center;
  flex-shrink:0;
}

.sidebar-footer{
  margin-top:auto;
  padding:14px 12px 0;
  color:#94a3b8;
  font-size:12px;
  line-height:1.6;
}

/* ORIGINAL PROFILE UI */
.container{
  max-width:1240px;
  width:calc(100% - 40px);
  margin:34px auto;
}

.topbar{
  display:flex;
  justify-content:space-between;
  align-items:flex-start;
  gap:20px;
  margin-bottom:28px;
  flex-wrap:wrap;
}

.topbar-left h1{
  font-size:52px;
  font-weight:900;
  line-height:1;
  letter-spacing:-2px;
  margin-bottom:10px;
}

.topbar-left p{
  color:var(--muted);
  font-size:16px;
  line-height:1.8;
  max-width:720px;
}

.topbar-actions{
  display:flex;
  gap:12px;
  flex-wrap:wrap;
}

.btn{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  gap:8px;
  min-height:50px;
  padding:12px 20px;
  border-radius:16px;
  font-weight:800;
  font-size:15px;
  text-decoration:none;
  border:1px solid transparent;
  cursor:pointer;
  transition:all 0.2s ease;
}

.btn:hover{
  transform:translateY(-1px);
}

.btn-primary{
  background:linear-gradient(135deg,var(--primary),var(--primary2));
  color:#fff;
  box-shadow:0 10px 24px rgba(37,99,235,0.22);
}

.btn-primary:hover{
  background:linear-gradient(135deg,#1d4ed8,#2563eb);
}

.btn-secondary{
  background:#fff;
  color:#0f172a;
  border-color:#dbe2ea;
  box-shadow:0 8px 20px rgba(15,23,42,0.05);
}

.btn-secondary:hover{
  background:#f8fafc;
}

.alert{
  padding:16px 18px;
  border-radius:16px;
  margin-bottom:22px;
  font-size:14px;
  font-weight:700;
  border:1px solid transparent;
}

.alert-success{
  background:var(--success-soft);
  border-color:#bbf7d0;
  color:var(--success);
}

.alert-error{
  background:var(--danger-soft);
  border-color:#fecaca;
  color:var(--danger);
}

.summary{
  background:var(--panel);
  padding:26px;
  border-radius:28px;
  box-shadow:var(--shadow);
  margin-bottom:24px;
  border:1px solid var(--line);
  backdrop-filter:blur(12px);
}

.summary-grid{
  display:grid;
  grid-template-columns:repeat(3,1fr);
  gap:16px;
  margin-top:18px;
}

.box{
  background:rgba(255,255,255,0.75);
  padding:18px;
  border-radius:18px;
  border:1px solid #dbeafe;
}

.label{
  font-size:12px;
  color:var(--muted);
  text-transform:uppercase;
  font-weight:800;
  letter-spacing:.7px;
  margin-bottom:8px;
}

.value{
  font-size:18px;
  font-weight:800;
  word-break:break-word;
  line-height:1.5;
}

.grid{
  display:grid;
  grid-template-columns:1.2fr 0.8fr;
  gap:20px;
}

.card{
  background:var(--panel);
  padding:26px;
  border-radius:28px;
  box-shadow:var(--shadow-soft);
  border:1px solid var(--line);
  backdrop-filter:blur(10px);
}

.card p{
  color:var(--muted);
  margin-bottom:18px;
  line-height:1.8;
  font-size:15px;
}

.icon-title{
  display:flex;
  align-items:center;
  gap:12px;
  margin-bottom:12px;
}

.icon-title h2{
  font-size:28px;
  font-weight:900;
  letter-spacing:-0.8px;
}

.icon-box{
  width:46px;
  height:46px;
  background:linear-gradient(135deg,var(--primary),var(--primary2));
  color:#fff;
  border-radius:14px;
  display:flex;
  align-items:center;
  justify-content:center;
  flex-shrink:0;
  box-shadow:0 10px 20px rgba(37,99,235,0.18);
}

.form-group{
  margin-bottom:18px;
}

label{
  display:block;
  font-weight:800;
  margin-bottom:8px;
  color:#0f172a;
  font-size:14px;
}

input{
  width:100%;
  height:52px;
  border-radius:14px;
  border:1px solid #dbe2ea;
  padding:0 15px;
  font-size:15px;
  background:#f8fbff;
  transition:all 0.2s ease;
  color:#0f172a;
}

input:focus{
  outline:none;
  border-color:#2563eb;
  background:#fff;
  box-shadow:0 0 0 4px rgba(37,99,235,0.10);
}

.submit-btn{
  margin-top:8px;
  width:100%;
}

.note-box{
  background:#f8fafc;
  border:1px solid #e5edf7;
  border-radius:16px;
  padding:16px;
  color:var(--muted);
  line-height:1.8;
  font-size:14px;
  margin-top:18px;
}

.helper-text{
  font-size:13px;
  color:var(--muted);
  margin-top:10px;
  line-height:1.7;
}

@media (max-width:900px){
  .app{
    grid-template-columns:1fr;
  }

  .sidebar{
    padding:20px 16px;
  }

  .grid{
    grid-template-columns:1fr;
  }

  .summary-grid{
    grid-template-columns:1fr;
  }

  .topbar{
    flex-direction:column;
    align-items:flex-start;
  }

  .topbar-actions{
    width:100%;
  }

  .topbar-left h1{
    font-size:38px;
    letter-spacing:-1.2px;
  }
}
</style>
</head>
<body>

<div class="app">

<?php include 'sidebar.php'; ?>

<main>
<div class="container">

  <?php if ($success): ?>
    <div class="alert alert-success">
      <?php echo htmlspecialchars($success); ?>
    </div>
  <?php endif; ?>

  <?php if ($error): ?>
    <div class="alert alert-error">
      <?php echo htmlspecialchars($error); ?>
    </div>
  <?php endif; ?>

  <div class="topbar">
    <div class="topbar-left">
      <h1>My Profile</h1>
      <p>Manage your account information and update your password securely.</p>
    </div>

    <div class="topbar-actions">
      <a href="dashboard.php" class="btn btn-secondary">
        <i data-lucide="layout-dashboard"></i>
        <span>Dashboard</span>
      </a>

      <a href="../logout.php" class="btn btn-primary">
        <i data-lucide="log-out"></i>
        <span>Logout</span>
      </a>
    </div>
  </div>

  <div class="summary">
    <div class="icon-title">
      <div class="icon-box">
        <i data-lucide="user"></i>
      </div>
      <h2>Profile Overview</h2>
    </div>

    <div class="summary-grid">
      <div class="box">
        <div class="label">Full Name</div>
        <div class="value"><?php echo htmlspecialchars($full_name); ?></div>
      </div>

      <div class="box">
        <div class="label">Email</div>
        <div class="value"><?php echo !empty($email) ? htmlspecialchars($email) : "Not set"; ?></div>
      </div>

      <div class="box">
        <div class="label">Mobile</div>
        <div class="value"><?php echo htmlspecialchars($mobile); ?></div>
      </div>
    </div>
  </div>

  <div class="grid">
    <div class="card">
      <div class="icon-title">
        <div class="icon-box">
          <i data-lucide="square-pen"></i>
        </div>
        <h2>Update Profile</h2>
      </div>
      <p>Edit your personal details and contact information.</p>

      <form method="POST">
        <input type="hidden" name="update_profile" value="1">

        <div class="form-group">
          <label for="full_name">Full Name</label>
          <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($full_name); ?>" required>
        </div>

        <div class="form-group">
          <label for="email">Email Address</label>
          <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>">
        </div>

        <div class="form-group">
          <label for="mobile">Mobile Number</label>
          <input type="text" id="mobile" name="mobile" value="<?php echo htmlspecialchars($mobile); ?>" required>
        </div>

        <button type="submit" class="btn btn-primary submit-btn">
          <i data-lucide="save"></i>
          <span>Save Changes</span>
        </button>

        <div class="helper-text">
          Changes only save when you actually update at least one field.
        </div>
      </form>
    </div>

    <div class="card">
      <div class="icon-title">
        <div class="icon-box">
          <i data-lucide="lock"></i>
        </div>
        <h2>Change Password</h2>
      </div>
      <p>Update your password to keep your account secure.</p>

      <form action="update_password.php" method="POST">
        <div class="form-group">
          <label for="current_password">Current Password</label>
          <input type="password" id="current_password" name="current_password" required>
        </div>

        <div class="form-group">
          <label for="new_password">New Password</label>
          <input type="password" id="new_password" name="new_password" required>
        </div>

        <div class="form-group">
          <label for="confirm_password">Confirm Password</label>
          <input type="password" id="confirm_password" name="confirm_password" required>
        </div>

        <button type="submit" class="btn btn-primary submit-btn">
          <i data-lucide="key-round"></i>
          <span>Update Password</span>
        </button>
      </form>

      <div class="note-box">
        Use a strong password with a mix of letters, numbers, and symbols for better account security.
      </div>
    </div>
  </div>

</div>
</main>

</div>

<script>
lucide.createIcons();
</script>

</body>
</html>