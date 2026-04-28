<?php
require_once __DIR__ . '/../config/init.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: /patient/dashboard.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $login = trim($_POST['login'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if ($full_name === '' || $login === '' || $password === '' || $confirm_password === '') {
        $error = "Please fill in all fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    } else {
        try {
            $email = filter_var($login, FILTER_VALIDATE_EMAIL) ? $login : null;
            $mobile_number = !$email ? $login : null;

            if ($email) {
                $check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                $check->execute([$email]);
            } else {
                $check = $pdo->prepare("SELECT id FROM users WHERE mobile_number = ? LIMIT 1");
                $check->execute([$mobile_number]);
            }

            if ($check->fetch()) {
                $error = "Account already exists.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, mobile_number, password) VALUES (?, ?, ?, ?)");
                $stmt->execute([$full_name, $email, $mobile_number, $hashed_password]);

                    $_SESSION['user_id'] = $pdo->lastInsertId();
                    $_SESSION['role'] = 'patient';
                    $_SESSION['full_name'] = $full_name;

                    header('Location: /patient/dashboard.php');
                    exit();
            }
        } catch (PDOException $e) {
            $error = "Registration error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | QueueSmart Clinic</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:'Inter',sans-serif;
        }

        :root{
            --bg:#eef5ff;
            --bg-soft:#e8f1ff;
            --panel:#ffffff;
            --panel-soft:#f8fbff;
            --text:#102033;
            --muted:#64748b;
            --border:rgba(16,32,51,0.10);
            --blue:#2563eb;
            --blue-2:#3b82f6;
            --blue-3:#dbeafe;
            --blue-4:#eff6ff;
            --shadow:0 20px 50px rgba(16,32,51,0.08);
            --success-bg:#ecfdf3;
            --success-border:rgba(34,197,94,0.22);
            --success-text:#15803d;
        }

        body{
            min-height:100vh;
            color:var(--text);
            background:
                radial-gradient(circle at top left, rgba(37,99,235,0.10), transparent 20%),
                radial-gradient(circle at top right, rgba(59,130,246,0.10), transparent 20%),
                linear-gradient(180deg,var(--bg) 0%, var(--bg-soft) 100%);
        }

        a{
            text-decoration:none;
            color:inherit;
        }

        .page{
            min-height:100vh;
            width:min(1280px, calc(100% - 40px));
            margin:0 auto;
            display:flex;
            align-items:center;
            justify-content:center;
            padding:28px 0;
        }

        .shell{
            width:100%;
            background:rgba(255,255,255,0.78);
            backdrop-filter:blur(10px);
            border:1px solid rgba(255,255,255,0.84);
            border-radius:34px;
            box-shadow:var(--shadow);
            padding:22px;
        }

        .shell-top{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:12px;
            margin-bottom:18px;
        }

        .back-btn{
            width:46px;
            height:46px;
            border-radius:999px;
            border:1px solid var(--border);
            background:#fff;
            color:var(--text);
            display:inline-flex;
            align-items:center;
            justify-content:center;
            box-shadow:0 8px 20px rgba(16,32,51,0.06);
            transition:all 0.2s ease;
        }

        .back-btn:hover{
            transform:translateY(-1px);
            background:#f8fbff;
        }

        .back-btn svg{
            width:20px;
            height:20px;
        }

        .layout{
            display:grid;
            grid-template-columns:1.1fr 0.9fr;
            gap:26px;
            align-items:center;
        }

        .left{
            padding:18px 12px 12px 12px;
        }

        .brand{
            margin-bottom:14px;
        }

        .brand h1{
            font-size:22px;
            font-weight:800;
            letter-spacing:-0.7px;
            margin-bottom:4px;
        }

        .brand p{
            font-size:13px;
            color:var(--muted);
        }

        .eyebrow{
            display:inline-flex;
            align-items:center;
            gap:8px;
            padding:8px 14px;
            border-radius:999px;
            background:var(--blue-4);
            color:var(--blue);
            border:1px solid #bfdbfe;
            font-size:12px;
            font-weight:800;
            letter-spacing:0.8px;
            margin-bottom:18px;
        }

        .left h2{
            font-size:56px;
            line-height:0.95;
            letter-spacing:-2.2px;
            max-width:700px;
            margin-bottom:18px;
            font-weight:900;
        }

        .left h2 span{
            color:var(--blue);
        }

        .left .lead{
            max-width:650px;
            color:var(--muted);
            font-size:15px;
            line-height:1.9;
            margin-bottom:28px;
        }

        .feature-grid{
            display:grid;
            grid-template-columns:repeat(3,1fr);
            gap:14px;
        }

        .feature{
            padding:18px 16px;
            border-radius:22px;
            border:1px solid #dbeafe;
            background:rgba(255,255,255,0.78);
            box-shadow:0 10px 30px rgba(37,99,235,0.05);
        }

        .feature h3{
            font-size:16px;
            margin-bottom:8px;
            letter-spacing:-0.3px;
        }

        .feature p{
            font-size:13px;
            line-height:1.7;
            color:var(--muted);
        }

        .right{
            display:flex;
            justify-content:center;
        }

        .register-card{
            width:100%;
            max-width:430px;
            background:var(--panel);
            border:1px solid #dbeafe;
            border-radius:28px;
            box-shadow:var(--shadow);
            padding:34px 28px;
        }

        .register-card h3{
            font-size:30px;
            font-weight:800;
            letter-spacing:-1px;
            margin-bottom:8px;
        }

        .register-card .sub{
            font-size:14px;
            color:var(--muted);
            line-height:1.7;
            margin-bottom:22px;
        }

        .error{
            margin-bottom:16px;
            padding:13px 14px;
            border-radius:14px;
            background:#fef2f2;
            border:1px solid rgba(220,38,38,0.18);
            color:#dc2626;
            font-size:13px;
        }

        .success{
            margin-bottom:16px;
            padding:13px 14px;
            border-radius:14px;
            background:var(--success-bg);
            border:1px solid var(--success-border);
            color:var(--success-text);
            font-size:13px;
        }

        .form-group{
            margin-bottom:18px;
        }

        label{
            display:block;
            margin-bottom:8px;
            font-size:13px;
            font-weight:700;
            color:var(--text);
        }

        .input{
            width:100%;
            padding:15px 16px;
            border-radius:16px;
            border:1px solid #dbeafe;
            background:var(--panel-soft);
            font-size:14px;
            color:var(--text);
            outline:none;
            transition:0.2s ease;
        }

        .input:focus{
            border-color:rgba(37,99,235,0.35);
            box-shadow:0 0 0 4px rgba(37,99,235,0.08);
            background:#fff;
        }

        .helper{
            margin-top:8px;
            font-size:12px;
            color:var(--muted);
        }

        .submit-btn{
            width:100%;
            min-height:52px;
            border:none;
            border-radius:999px;
            background:linear-gradient(135deg,var(--blue),var(--blue-2));
            color:#fff;
            font-size:14px;
            font-weight:800;
            cursor:pointer;
            box-shadow:0 12px 26px rgba(37,99,235,0.18);
            transition:0.2s ease;
        }

        .submit-btn:hover{
            transform:translateY(-1px);
        }

        .footer-note{
            margin-top:18px;
            text-align:center;
            color:var(--muted);
            font-size:12px;
            line-height:1.7;
        }

        .signin-note{
            margin-top:16px;
            text-align:center;
            color:var(--muted);
            font-size:13px;
        }

        .signin-note a{
            color:var(--blue);
            font-weight:700;
        }

        @media (max-width: 1080px){
            .layout{
                grid-template-columns:1fr;
            }

            .left h2{
                font-size:46px;
                letter-spacing:-1.8px;
            }

            .feature-grid{
                grid-template-columns:1fr;
            }
        }

        @media (max-width: 680px){
            .page{
                width:min(100% - 24px, 100%);
            }

            .shell{
                padding:16px;
                border-radius:24px;
            }

            .register-card{
                padding:24px 18px;
                border-radius:22px;
            }

            .left{
                padding:8px;
            }

            .left h2{
                font-size:36px;
                letter-spacing:-1.3px;
            }

            .back-btn{
                width:42px;
                height:42px;
            }
        }
    </style>
</head>
<body>

<div class="page">
    <div class="shell">
        <div class="shell-top">
            <a href="../index.php" class="back-btn" aria-label="Back to landing page">
                <i data-lucide="arrow-left"></i>
            </a>
        </div>

        <div class="layout">
            <div class="left">
                <div class="brand">
                    <h1>QueueSmart Clinic</h1>
                    <p>Smart Queue Management System</p>
                </div>

                <div class="eyebrow">CREATE ACCOUNT</div>

                <h2>Start with a <span>professional clinic account</span></h2>

                <p class="lead">
                    Register to access appointments, queue services, and clinic features through a modern platform designed for efficiency, accessibility, and a polished user experience.
                </p>

                <div class="feature-grid">
                    <div class="feature">
                        <h3>Fast Setup</h3>
                        <p>Create your account in just a few steps with clean and guided registration.</p>
                    </div>

                    <div class="feature">
                        <h3>Secure Access</h3>
                        <p>Your account credentials are protected for safe and reliable system use.</p>
                    </div>

                    <div class="feature">
                        <h3>Smart Workflow</h3>
                        <p>Built for better clinic transactions and smoother digital queue operations.</p>
                    </div>
                </div>
            </div>

            <div class="right">
                <div class="register-card">
                    <h3>Create Account</h3>
                    <p class="sub">Fill in your information to register in QueueSmart Clinic.</p>

                    <?php if ($error): ?>
                        <div class="error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="success"><?php echo htmlspecialchars($success); ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="form-group">
                            <label for="full_name">Full Name</label>
                            <input class="input" type="text" id="full_name" name="full_name" placeholder="Enter your full name" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="login">Email or Mobile Number</label>
                            <input class="input" type="text" id="login" name="login" placeholder="Enter your email or mobile number" value="<?php echo htmlspecialchars($_POST['login'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="password">Password</label>
                            <input class="input" type="password" id="password" name="password" placeholder="Create password">
                            <div class="helper">Use at least 8 characters for a stronger password.</div>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm Password</label>
                            <input class="input" type="password" id="confirm_password" name="confirm_password" placeholder="Confirm password">
                        </div>

                        <button type="submit" class="submit-btn">Create Account</button>
                    </form>

                    <div class="signin-note">
                        Already have an account? <a href="login.php">Sign in</a>
                    </div>

                    <div class="footer-note">
                        Registration portal for QueueSmart Clinic users.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();
</script>

</body>
</html>