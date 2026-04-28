<?php
session_start();
require_once __DIR__ . '/../config/db.php';

$error = '';
$identifier = '';

function redirectByRole(string $role): void
{
    $role = strtolower(trim($role));

    if ($role === 'patient') {
        header('Location: ../patient/dashboard.php');
        exit();
    }

    if ($role === 'receptionist') {
        header('Location: ../staff/dashboard.php');
        exit();
    }

    if ($role === 'doctor') {
        header('Location: ../doctor/dashboard.php');
        exit();
    }

    if ($role === 'clinic_admin') {
        header('Location: ../admin/dashboard.php');
        exit();
    }

    if ($role === 'system_admin') {
        header('Location: ../superadmin/dashboard.php');
        exit();
    }

    header('Location: ../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['login'] ?? $_POST['identifier'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        $error = 'Please enter your email/mobile number and password.';
    } else {
        try {
            $stmt = $conn->prepare("
                SELECT *
                FROM users
                WHERE email = :identifier
                   OR mobile_number = :identifier
                LIMIT 1
            ");
            $stmt->execute([':identifier' => $identifier]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || $password !== ($user['password'] ?? '')) {
                $error = 'Invalid login credentials.';
            } else {
                session_regenerate_id(true);

                $role = strtolower(trim((string)($user['role'] ?? '')));
                $fullName = $user['full_name'] ?? 'User';
                $email = $user['email'] ?? '';

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $fullName;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = $role;
                $_SESSION['logged_in'] = true;

                if ($role === 'patient') {
                    $_SESSION['patient_id'] = $user['id'];
                    $_SESSION['patient_name'] = $fullName;
                    $_SESSION['patient_email'] = $email;
                }

                if ($role === 'receptionist') {
                    $_SESSION['staff_id'] = $user['id'];
                    $_SESSION['staff_name'] = $fullName;
                    $_SESSION['staff_email'] = $email;
                }

                if ($role === 'doctor') {
                    $_SESSION['doctor_id'] = $user['id'];
                    $_SESSION['doctor_name'] = $fullName;
                    $_SESSION['doctor_email'] = $email;
                }

                if ($role === 'clinic_admin') {
                    $_SESSION['admin_id'] = $user['id'];
                    $_SESSION['admin_name'] = $fullName;
                    $_SESSION['admin_email'] = $email;
                    $_SESSION['admin_logged_in'] = true;
                }

                if ($role === 'system_admin') {
                    $_SESSION['superadmin_id'] = $user['id'];
                    $_SESSION['superadmin_name'] = $fullName;
                    $_SESSION['superadmin_email'] = $email;
                }

                redirectByRole($role);
            }
        } catch (PDOException $e) {
            $error = 'Login failed: ' . $e->getMessage();
        }
    }
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | QueueSmart Clinic</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Inter',sans-serif;
}

:root{
    --bg:#eef4ff;
    --bg2:#f8fbff;
    --panel:#ffffff;
    --line:#dbeafe;
    --text:#0f172a;
    --muted:#64748b;
    --primary:#2563eb;
    --primary2:#3b82f6;
    --primary-soft:#eff6ff;
    --danger:#dc2626;
    --danger-soft:#fef2f2;
    --shadow:0 18px 45px rgba(37,99,235,0.10);
    --shadow-soft:0 10px 24px rgba(15,23,42,0.06);
}

body{
    min-height:100vh;
    color:var(--text);
    background:
        radial-gradient(circle at top left, rgba(37,99,235,0.12), transparent 22%),
        radial-gradient(circle at top right, rgba(59,130,246,0.10), transparent 20%),
        linear-gradient(180deg,var(--bg) 0%,var(--bg2) 100%);
}

a{
    text-decoration:none;
    color:inherit;
}

.page{
    min-height:100vh;
    display:grid;
    place-items:center;
    padding:24px;
}

.shell{
    width:100%;
    max-width:1280px;
    background:rgba(255,255,255,0.55);
    border:1px solid rgba(255,255,255,0.85);
    border-radius:34px;
    padding:28px;
    box-shadow:var(--shadow);
    backdrop-filter:blur(12px);
}

.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:16px;
    margin-bottom:26px;
    flex-wrap:wrap;
}

.back-btn{
    width:46px;
    height:46px;
    border-radius:50%;
    border:1px solid var(--line);
    background:#fff;
    color:var(--text);
    display:inline-flex;
    align-items:center;
    justify-content:center;
    font-size:24px;
    box-shadow:var(--shadow-soft);
}

.portal-pill{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:10px 18px;
    border-radius:999px;
    background:#ffffff;
    border:1px solid var(--line);
    color:var(--text);
    font-weight:800;
    font-size:14px;
}

.grid{
    display:grid;
    grid-template-columns:1.15fr .85fr;
    gap:28px;
    align-items:center;
}

.left{
    padding:12px 6px 12px 8px;
}

.brand{
    font-size:17px;
    font-weight:900;
    margin-bottom:4px;
    color:var(--text);
}

.brand-sub{
    font-size:14px;
    color:var(--muted);
    margin-bottom:22px;
}

.eyebrow{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:9px 15px;
    border-radius:999px;
    background:var(--primary-soft);
    border:1px solid #bfdbfe;
    color:var(--primary);
    font-size:12px;
    font-weight:800;
    letter-spacing:.08em;
    text-transform:uppercase;
    margin-bottom:18px;
}

.hero-title{
    font-size:64px;
    line-height:.96;
    letter-spacing:-.05em;
    font-weight:900;
    max-width:760px;
    margin-bottom:22px;
    color:var(--text);
}

.hero-title .accent{
    color:var(--primary);
}

.hero-copy{
    max-width:700px;
    font-size:17px;
    line-height:1.9;
    color:var(--muted);
    margin-bottom:26px;
}

.feature-grid{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:14px;
    max-width:760px;
}

.feature-card{
    background:#ffffff;
    border:1px solid var(--line);
    border-radius:20px;
    padding:18px 16px;
    box-shadow:var(--shadow-soft);
}

.feature-card h3{
    font-size:17px;
    font-weight:800;
    margin-bottom:8px;
}

.feature-card p{
    font-size:14px;
    line-height:1.7;
    color:var(--muted);
}

.right{
    display:flex;
    justify-content:center;
}

.login-card{
    width:100%;
    max-width:430px;
    background:#ffffff;
    border:1px solid var(--line);
    border-radius:28px;
    padding:30px 26px;
    box-shadow:var(--shadow);
}

.card-pill{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:10px 16px;
    border-radius:999px;
    background:#f8fafc;
    border:1px solid var(--line);
    color:var(--text);
    font-size:13px;
    font-weight:800;
    margin-bottom:18px;
}

.login-card h2{
    font-size:34px;
    line-height:1;
    letter-spacing:-.04em;
    font-weight:900;
    margin-bottom:12px;
}

.login-sub{
    color:var(--muted);
    font-size:15px;
    line-height:1.8;
    margin-bottom:22px;
}

.error-box{
    background:var(--danger-soft);
    border:1px solid #fecaca;
    color:var(--danger);
    border-radius:16px;
    padding:14px 15px;
    margin-bottom:16px;
    font-size:14px;
    line-height:1.6;
    font-weight:600;
}

.field{
    margin-bottom:16px;
}

.field label{
    display:block;
    font-size:14px;
    font-weight:800;
    margin-bottom:8px;
    color:var(--text);
}

.field input{
    width:100%;
    height:52px;
    border:1px solid var(--line);
    border-radius:16px;
    background:#f8fbff;
    padding:0 16px;
    font-size:14px;
    color:var(--text);
    transition:.2s ease;
}

.field input:focus{
    outline:none;
    border-color:var(--primary);
    background:#ffffff;
    box-shadow:0 0 0 4px rgba(37,99,235,0.10);
}

.remember-wrap{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    margin:10px 0 14px;
    flex-wrap:wrap;
}

.remember-wrap label{
    display:flex;
    align-items:center;
    gap:8px;
    font-size:14px;
    color:var(--muted);
}

.submit-btn{
    position:relative;
    z-index:10;
    display:block;
    width:100%;
    height:54px;
    border:none;
    border-radius:18px;
    background:linear-gradient(135deg,var(--primary),var(--primary2));
    color:#ffffff;
    font-size:15px;
    font-weight:800;
    cursor:pointer;
    transition:.2s ease;
    margin-top:8px;
    box-shadow:0 12px 24px rgba(37,99,235,0.22);
    pointer-events:auto;
}

.register-box{
    margin-top:18px;
    text-align:center;
    font-size:14px;
    color:var(--muted);
    line-height:1.8;
}

.register-box a{
    color:var(--primary);
    font-weight:800;
}

@media (max-width:1024px){
    .grid{
        grid-template-columns:1fr;
    }

    .hero-title{
        font-size:46px;
    }

    .feature-grid{
        grid-template-columns:1fr;
    }

    .login-card{
        max-width:none;
    }
}

@media (max-width:640px){
    .shell{
        padding:20px;
        border-radius:24px;
    }

    .hero-title{
        font-size:38px;
    }

    .login-card{
        padding:24px 18px;
    }
}
</style>
</head>
<body>
<div class="page">
    <div class="shell">
        <div class="topbar">
            <a href="../index.php" class="back-btn">←</a>
            <div class="portal-pill">Unified Login Portal</div>
        </div>

        <div class="grid">
            <section class="left">
                <div class="brand">QueueSmart Clinic</div>
                <div class="brand-sub">Smart Queue Management System</div>

                <span class="eyebrow">Secure Login Portal</span>

                <h1 class="hero-title">
                    Access your <span class="accent">clinic system</span>
                </h1>

                <p class="hero-copy">
                    Sign in to manage appointments, queue tracking, consultations, clinic operations,
                    and system administration through one secure login page.
                </p>

                <div class="feature-grid">
                    <div class="feature-card">
                        <h3>Patients</h3>
                        <p>Book appointments, check visit status, manage your profile, and track your queue.</p>
                    </div>

                    <div class="feature-card">
                        <h3>Clinic Staff</h3>
                        <p>Support front desk work, patient check-ins, queue handling, and appointment validation.</p>
                    </div>

                    <div class="feature-card">
                        <h3>Admins & Doctors</h3>
                        <p>Access doctor, clinic admin, and system administrator functions based on your role.</p>
                    </div>
                </div>
            </section>

            <section class="right">
                <div class="login-card">
                    <div class="card-pill">Login</div>

                    <h2>Sign In</h2>
                    <p class="login-sub">
                        Enter your credentials to continue. The backend will automatically detect your account role.
                    </p>

                    <?php if ($error !== ''): ?>
                        <div class="error-box"><?php echo e($error); ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="field">
                            <label for="login">Email or Mobile Number</label>
                            <input
                                type="text"
                                id="login"
                                name="login"
                                placeholder="Enter email or mobile number"
                                value="<?php echo e($identifier); ?>"
                                autocomplete="off"
                                required
                            >
                        </div>

                        <div class="field">
                            <label for="password">Password</label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                autocomplete="off"
                                required
                            >
                        </div>

                        <div class="remember-wrap">
                            <label>
                                <input type="checkbox" name="remember_me">
                                Remember me
                            </label>
                            <a href="forgot_password.php">Forgot password?</a>
                        </div>

                        <button type="submit" name="login_submit" class="submit-btn">Login Now</button>
                    </form>

                    <div class="register-box">
                        No account yet?
                        <a href="register.php">Create one</a>
                        <br>
                        <span>Create account is for patients only.</span>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
</body>
</html>