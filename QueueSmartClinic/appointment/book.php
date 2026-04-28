<?php
require_once __DIR__ . '/../config/init.php';

if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$fullName = $_SESSION['fullname'] ?? 'Patient';
$email = $_SESSION['email'] ?? '';
$mobileNumber = $_SESSION['mobile_number'] ?? '';

$error = $_SESSION['appointment_error'] ?? '';
$success = $_SESSION['appointment_success'] ?? '';

unset($_SESSION['appointment_error'], $_SESSION['appointment_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment | QueueSmart Clinic</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:'Inter',sans-serif;
        }

        :root{
            --bg:#07111c;
            --bg-soft:#0b1626;
            --panel:#101d30;
            --card:#122134;
            --card-soft:rgba(255,255,255,0.03);
            --text:#ffffff;
            --muted:#97a8bc;
            --border:rgba(255,255,255,0.08);
            --accent:#f08a4b;
            --accent-2:#ffb27d;
            --success:#41c78a;
            --danger:#ff7b7b;
            --warning:#f7b84b;
            --shadow:0 18px 40px rgba(0,0,0,0.28);
        }

        body.light-mode{
            --bg:#eef4f9;
            --bg-soft:#e5edf5;
            --panel:#ffffff;
            --card:#ffffff;
            --card-soft:rgba(16,32,51,0.025);
            --text:#112236;
            --muted:#637589;
            --border:rgba(16,32,51,0.10);
            --accent:#e97730;
            --accent-2:#f2a06f;
            --success:#1f9e67;
            --danger:#d85a5a;
            --warning:#de8f10;
            --shadow:0 14px 34px rgba(16,32,51,0.10);
        }

        body{
            min-height:100vh;
            background:
                radial-gradient(circle at top left, rgba(240,138,75,0.10), transparent 20%),
                radial-gradient(circle at bottom right, rgba(255,178,125,0.08), transparent 18%),
                linear-gradient(135deg,var(--bg) 0%, var(--bg-soft) 100%);
            color:var(--text);
        }

        a{
            text-decoration:none;
            color:inherit;
        }

        .page{
            max-width:1240px;
            margin:0 auto;
            padding:26px 20px 32px;
        }

        .topbar{
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:16px;
            flex-wrap:wrap;
            margin-bottom:18px;
            padding:16px 18px;
            border:1px solid var(--border);
            border-radius:22px;
            background:rgba(255,255,255,0.04);
            box-shadow:var(--shadow);
            backdrop-filter:blur(14px);
        }

        .brand{
            display:flex;
            align-items:center;
            gap:14px;
        }

        .brand-mark{
            width:50px;
            height:50px;
            border-radius:16px;
            display:grid;
            place-items:center;
            background:linear-gradient(135deg,var(--accent),var(--accent-2));
            color:#fff;
            font-size:22px;
            font-weight:800;
            box-shadow:0 12px 24px rgba(240,138,75,0.22);
        }

        .brand-text h1{
            font-size:28px;
            font-weight:800;
            letter-spacing:-1px;
            margin-bottom:4px;
        }

        .brand-text p{
            color:var(--muted);
            font-size:13px;
        }

        .actions{
            display:flex;
            gap:10px;
            flex-wrap:wrap;
        }

        .btn{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            padding:12px 18px;
            border-radius:999px;
            border:1px solid var(--border);
            background:var(--card-soft);
            color:var(--text);
            text-decoration:none;
            font-size:14px;
            font-weight:700;
            cursor:pointer;
            transition:0.25s ease;
        }

        .btn-primary{
            border:none;
            background:linear-gradient(135deg,var(--accent),var(--accent-2));
            color:#fff;
            box-shadow:0 12px 26px rgba(240,138,75,0.24);
        }

        .btn:hover{
            transform:translateY(-1px);
        }

        .layout{
            display:grid;
            grid-template-columns:1.08fr 0.92fr;
            gap:18px;
        }

        .panel{
            background:rgba(255,255,255,0.045);
            border:1px solid var(--border);
            border-radius:28px;
            box-shadow:var(--shadow);
            backdrop-filter:blur(16px);
            -webkit-backdrop-filter:blur(16px);
        }

        .left-panel{
            padding:30px;
            position:relative;
            overflow:hidden;
        }

        .left-panel::before{
            content:"";
            position:absolute;
            width:320px;
            height:320px;
            border-radius:50%;
            right:-90px;
            top:-80px;
            background:rgba(240,138,75,0.10);
            filter:blur(16px);
        }

        .hero{
            position:relative;
            z-index:1;
            margin-bottom:20px;
        }

        .badge{
            display:inline-block;
            padding:8px 14px;
            border-radius:999px;
            border:1px solid rgba(240,138,75,0.20);
            background:rgba(240,138,75,0.10);
            color:var(--accent);
            font-size:12px;
            font-weight:800;
            letter-spacing:0.8px;
            margin-bottom:18px;
        }

        .hero h2{
            font-size:48px;
            line-height:1.02;
            letter-spacing:-1.8px;
            margin-bottom:14px;
            max-width:620px;
        }

        .hero h2 span{
            color:var(--accent);
        }

        .hero p{
            color:var(--muted);
            font-size:15px;
            line-height:1.8;
            max-width:650px;
        }

        .highlight-grid{
            position:relative;
            z-index:1;
            display:grid;
            grid-template-columns:repeat(3,1fr);
            gap:12px;
            margin-bottom:14px;
        }

        .highlight-card{
            padding:18px 16px;
            border-radius:20px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.04);
        }

        .highlight-card h3{
            font-size:18px;
            margin-bottom:8px;
            letter-spacing:-0.4px;
        }

        .highlight-card p{
            font-size:13px;
            line-height:1.6;
            color:var(--muted);
        }

        .left-grid{
            position:relative;
            z-index:1;
            display:grid;
            grid-template-columns:0.95fr 1.05fr;
            gap:14px;
            margin-bottom:14px;
        }

        .mini-card{
            padding:20px;
            border-radius:22px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.04);
        }

        .mini-card h4{
            font-size:18px;
            margin-bottom:14px;
            letter-spacing:-0.4px;
        }

        .info-list{
            display:grid;
            gap:10px;
        }

        .info-item{
            padding:12px 14px;
            border-radius:14px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.02);
        }

        .info-item .k{
            font-size:12px;
            color:var(--muted);
            margin-bottom:4px;
        }

        .info-item .v{
            font-size:14px;
            font-weight:700;
            word-break:break-word;
        }

        .steps{
            display:grid;
            gap:12px;
        }

        .step{
            display:flex;
            gap:12px;
            align-items:flex-start;
            padding-bottom:12px;
            border-bottom:1px solid var(--border);
        }

        .step:last-child{
            border-bottom:none;
            padding-bottom:0;
        }

        .step-no{
            width:30px;
            height:30px;
            border-radius:50%;
            display:flex;
            align-items:center;
            justify-content:center;
            background:rgba(240,138,75,0.12);
            color:var(--accent);
            font-size:13px;
            font-weight:800;
            flex-shrink:0;
        }

        .step-text h5{
            font-size:14px;
            margin-bottom:4px;
        }

        .step-text p{
            color:var(--muted);
            font-size:12px;
            line-height:1.6;
        }

        .notice{
            position:relative;
            z-index:1;
            padding:18px 20px;
            border-radius:22px;
            border:1px solid rgba(240,138,75,0.18);
            background:linear-gradient(135deg, rgba(240,138,75,0.12), rgba(255,178,125,0.04));
        }

        .notice h4{
            font-size:17px;
            margin-bottom:10px;
            letter-spacing:-0.3px;
        }

        .notice ul{
            padding-left:18px;
            color:var(--muted);
            line-height:1.8;
            font-size:13px;
        }

        .right-panel{
            padding:28px;
        }

        .form-header{
            margin-bottom:20px;
        }

        .form-header h3{
            font-size:34px;
            font-weight:800;
            margin-bottom:8px;
            letter-spacing:-1px;
        }

        .sub{
            color:var(--muted);
            font-size:14px;
            line-height:1.7;
        }

        .message{
            margin-bottom:18px;
            padding:14px 16px;
            border-radius:16px;
            font-size:14px;
            border:1px solid;
        }

        .message.error{
            background:rgba(255,80,80,0.10);
            border-color:rgba(255,80,80,0.25);
            color:#ff8d8d;
        }

        .message.success{
            background:rgba(65,199,138,0.10);
            border-color:rgba(65,199,138,0.25);
            color:var(--success);
        }

        .form-shell{
            border:1px solid var(--border);
            border-radius:22px;
            padding:18px;
            background:rgba(255,255,255,0.025);
        }

        .group-title{
            font-size:13px;
            font-weight:800;
            letter-spacing:0.6px;
            color:var(--accent);
            margin-bottom:14px;
            text-transform:uppercase;
        }

        .form-group{
            margin-bottom:16px;
        }

        .form-row{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:14px;
        }

        .form-group label{
            display:block;
            margin-bottom:8px;
            font-size:14px;
            font-weight:700;
            color:var(--text);
        }

        .form-control{
            width:100%;
            padding:15px 16px;
            border-radius:16px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.03);
            color:var(--text);
            font-size:15px;
            outline:none;
            transition:0.25s ease;
            appearance:none;
            -webkit-appearance:none;
            -moz-appearance:none;
        }

        .form-control::placeholder{
            color:var(--muted);
        }

        .form-control:focus{
            border-color:rgba(240,138,75,0.7);
            box-shadow:0 0 0 4px rgba(240,138,75,0.12);
            background:rgba(255,255,255,0.05);
        }

        .select-wrap{
            position:relative;
        }

        .select-wrap::after{
            content:"⌄";
            position:absolute;
            right:16px;
            top:50%;
            transform:translateY(-50%);
            color:var(--muted);
            font-size:18px;
            pointer-events:none;
            line-height:1;
        }

        textarea.form-control{
            min-height:120px;
            resize:vertical;
        }

        .helper{
            margin-top:8px;
            font-size:12px;
            color:var(--muted);
            line-height:1.5;
        }

        .submit-wrap{
            margin-top:20px;
        }

        .submit-btn{
            width:100%;
            min-height:54px;
            font-size:15px;
            letter-spacing:0.2px;
        }

        .bottom-note{
            margin-top:12px;
            text-align:center;
            color:var(--muted);
            font-size:12px;
            line-height:1.6;
        }

        @media (max-width: 980px){
            .layout{
                grid-template-columns:1fr;
            }

            .highlight-grid{
                grid-template-columns:1fr;
            }

            .left-grid{
                grid-template-columns:1fr;
            }

            .form-row{
                grid-template-columns:1fr;
            }

            .hero h2{
                font-size:36px;
            }
        }
    </style>
</head>
<body id="body">

<div class="page">
    <div class="topbar">
        <div class="brand">
            <div class="brand-mark">Q</div>
            <div class="brand-text">
                <h1>QueueSmart Clinic</h1>
                <p>Smart Queue Management System</p>
            </div>
        </div>

        <div class="actions">
            <a href="../dashboard.php" class="btn">← Back to Dashboard</a>
            <button class="btn" type="button" onclick="toggleTheme()" id="themeToggle">🌙 Dark</button>
        </div>
    </div>

    <div class="layout">
        <div class="panel left-panel">
            <div class="hero">
                <div class="badge">Appointment Request</div>
                <h2>Book your <span>clinic visit</span> in a cleaner, faster way</h2>
                <p>
                    Hello, <?php echo htmlspecialchars($fullName); ?>. Complete the booking form with your preferred
                    service, schedule, and visit details so your request can be processed faster and reflected in your dashboard.
                </p>
            </div>

            <div class="highlight-grid">
                <div class="highlight-card">
                    <h3>Fast</h3>
                    <p>Submit your request in just a few guided steps.</p>
                </div>
                <div class="highlight-card">
                    <h3>Clear</h3>
                    <p>Organized details help the clinic review your booking quickly.</p>
                </div>
                <div class="highlight-card">
                    <h3>Connected</h3>
                    <p>Your appointment works with your queue and patient dashboard.</p>
                </div>
            </div>

            <div class="left-grid">
                <div class="mini-card">
                    <h4>Patient Summary</h4>
                    <div class="info-list">
                        <div class="info-item">
                            <div class="k">Full Name</div>
                            <div class="v"><?php echo htmlspecialchars($fullName); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="k">Email</div>
                            <div class="v"><?php echo htmlspecialchars($email ?: 'Not provided'); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="k">Mobile Number</div>
                            <div class="v"><?php echo htmlspecialchars($mobileNumber ?: 'Not provided'); ?></div>
                        </div>
                    </div>
                </div>

                <div class="mini-card">
                    <h4>How Booking Works</h4>
                    <div class="steps">
                        <div class="step">
                            <div class="step-no">1</div>
                            <div class="step-text">
                                <h5>Choose service and schedule</h5>
                                <p>Select the clinic service, preferred date, and preferred time.</p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-no">2</div>
                            <div class="step-text">
                                <h5>Enter visit details</h5>
                                <p>Add doctor preference, emergency contact, and important notes.</p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-no">3</div>
                            <div class="step-text">
                                <h5>Track your request</h5>
                                <p>Once submitted, your appointment can appear on your patient dashboard.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="notice">
                <h4>Before You Confirm</h4>
                <ul>
                    <li>Review your selected appointment date and time carefully.</li>
                    <li>Add symptoms, requests, or reminders in the notes section when needed.</li>
                    <li>Make sure your contact details are correct for updates from the clinic.</li>
                </ul>
            </div>
        </div>

        <div class="panel right-panel">
            <div class="form-header">
                <h3>Book Appointment</h3>
                <p class="sub">Complete the form below to send your appointment request to the clinic.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="message error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="message success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <div class="form-shell">
                <div class="group-title">Appointment Details</div>

                <form action="save_appointment.php" method="POST">
                    <div class="form-group">
                        <label for="service">Service</label>
                        <div class="select-wrap">
                            <select id="service" name="service" class="form-control" required>
                                <option value="">Select service</option>
                                <option value="General Consultation">General Consultation</option>
                                <option value="Follow-up Checkup">Follow-up Checkup</option>
                                <option value="Dental Consultation">Dental Consultation</option>
                                <option value="Pediatric Consultation">Pediatric Consultation</option>
                                <option value="Prenatal Checkup">Prenatal Checkup</option>
                                <option value="Vaccination">Vaccination</option>
                                <option value="Laboratory Request">Laboratory Request</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="appointment_date">Appointment Date</label>
                            <input type="date" id="appointment_date" name="appointment_date" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label for="appointment_time">Appointment Time</label>
                            <input type="time" id="appointment_time" name="appointment_time" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="provider_name">Doctor / Provider Name</label>
                        <input type="text" id="provider_name" name="provider_name" class="form-control" placeholder="Enter doctor or provider name">
                    </div>

                    <div class="form-group">
                        <label for="emergency_contact">Emergency Contact</label>
                        <input type="text" id="emergency_contact" name="emergency_contact" class="form-control" placeholder="Enter emergency contact number">
                    </div>

                    <div class="form-group">
                        <label for="notes">Additional Notes</label>
                        <textarea id="notes" name="notes" class="form-control" placeholder="Enter any concerns, symptoms, or requests"></textarea>
                        <div class="helper">Include symptoms, special requests, or important reminders for the clinic if needed.</div>
                    </div>

                    <div class="submit-wrap">
                        <button type="submit" class="btn btn-primary submit-btn">Confirm Booking</button>
                        <div class="bottom-note">Your request will be saved and processed by the clinic system.</div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleTheme() {
    const body = document.getElementById('body');
    const themeBtn = document.getElementById('themeToggle');

    body.classList.toggle('light-mode');

    if (body.classList.contains('light-mode')) {
        localStorage.setItem('qs_theme', 'light');
        themeBtn.textContent = '☀ Light';
    } else {
        localStorage.setItem('qs_theme', 'dark');
        themeBtn.textContent = '🌙 Dark';
    }
}

window.onload = function () {
    const savedTheme = localStorage.getItem('qs_theme');
    const themeBtn = document.getElementById('themeToggle');

    if (savedTheme === 'light') {
        document.getElementById('body').classList.add('light-mode');
        themeBtn.textContent = '☀ Light';
    } else {
        themeBtn.textContent = '🌙 Dark';
    }
};
</script>

</body>
</html>