<?php
// index.php - Central Authentication & Portal Launcher for Jeewaka Medical Center
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include './connection.php';
include_once __DIR__ . '/includes/logger.php';

$loginError = '';
$timeoutNotice = isset($_GET['timeout']) && $_GET['timeout'] == '1';

// Handle login submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username       = trim($_POST["uName"] ?? '');
    $password       = trim($_POST["password"] ?? '');
    $selectedOption = trim($_POST['flexRadioDefault'] ?? 'dashboard');

    if (empty($username) || empty($password)) {
        $loginError = 'Please enter both your User Name/Code and Password.';
    } else {
        // Query user credentials with role and department details
        $sql = "SELECT u.id, u.name AS userName, u.user_code, u.role_id, u.department_id, 
                       r.name AS level, d.name AS departmentName 
                FROM user u 
                LEFT JOIN role r ON u.role_id = r.id 
                LEFT JOIN department d ON u.department_id = d.id 
                WHERE (u.user_code = ? OR u.name = ?) AND u.password = ? AND u.status = 1 
                LIMIT 1";
        
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("sss", $username, $username, $password);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows > 0) {
                $user = $result->fetch_assoc();

                // Generate secure DB-backed session token
                $sessionToken = bin2hex(random_bytes(32));
                $_SESSION["user_id"]         = $user["id"];
                $_SESSION["user_name"]       = $user["userName"];
                $_SESSION["user_code"]       = $user["user_code"];
                $_SESSION["role_id"]         = $user["role_id"];
                $_SESSION["role_name"]       = $user["level"];
                $_SESSION["department_id"]   = $user["department_id"];
                $_SESSION["department_name"] = $user["departmentName"];
                $_SESSION["session_token"]   = $sessionToken;

                // Register session in user_sessions table
                $ip    = $_SERVER['REMOTE_ADDR'] ?? '';
                $agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                $stmtSession = $conn->prepare("INSERT INTO user_sessions (session_token, user_id, ip_address, user_agent) VALUES (?, ?, ?, ?)");
                if ($stmtSession) {
                    $stmtSession->bind_param("siss", $sessionToken, $user["id"], $ip, $agent);
                    $stmtSession->execute();
                    $stmtSession->close();
                }

                session_regenerate_id(true);
                $level    = strtolower($user["level"] ?? 'user');
                $userName = $user["userName"];

                // Audit log entry
                log_activity('LOGIN', 'AUTH', "Staff member '$userName' logged in successfully ($level role)", [
                    'user_id'   => $user['id'],
                    'user_name' => $userName,
                    'user_role' => $user['level']
                ]);

                // ── 100% USER-DRIVEN REDIRECTION MAPPING ──────────────────────────────
                switch ($selectedOption) {
                    case 'register':
                    case 'nfc-home':
                        $redirectPage = './home-nfc.php';
                        break;
                    case 'pharmacy':
                    case 'pos':
                        $redirectPage = './pharmacy.php';
                        break;
                    case 'payments':
                    case 'cashier':
                        $redirectPage = './payment.php';
                        break;
                    case 'admin':
                    case 'dashboard':
                    default:
                        $redirectPage = 'dashboard/';
                        break;
                }

                header("Location: $redirectPage");
                exit();
            } else {
                $loginError = 'Invalid User Name or Password. Please check your credentials and try again.';
            }
            $stmt->close();
        } else {
            $loginError = 'System database error. Please contact the administrator.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jeewaka Medical Center - Enterprise Portal Login</title>
    
    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            fontFamily: { 
                sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                mono: ['monospace']
            },
            colors: {
              brand: {
                50: '#f0f9ff',
                500: '#0284c7',
                600: '#0284c7',
                700: '#0369a1',
              }
            }
          }
        }
      }
    </script>
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>

    <style>
        .login-card {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.18), 0 10px 15px -3px rgba(15, 23, 42, 0.08);
        }
        .portal-card {
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            background-color: rgba(248, 250, 252, 0.95);
            border-color: #e2e8f0;
        }
        .portal-card:hover {
            background-color: #ffffff;
            border-color: #cbd5e1;
        }
        .portal-radio:checked + .portal-card {
            border-color: #2563eb;
            background-color: #eff6ff;
            box-shadow: 0 4px 12px -2px rgba(37, 99, 235, 0.2);
            transform: translateY(-2px);
        }
        .portal-radio:checked + .portal-card .portal-icon {
            color: #2563eb;
            background-color: #dbeafe;
            transform: scale(1.05);
        }
        .portal-radio:checked + .portal-card .portal-title {
            color: #1e3a8a;
        }
        .portal-radio:checked + .portal-card .portal-check {
            opacity: 1;
            transform: scale(1);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center lg:justify-end p-4 sm:p-6 lg:p-12 xl:pr-24 relative overflow-x-hidden text-slate-800 antialiased font-sans">

    <!-- Background Video Element -->
    <div class="fixed inset-0 overflow-hidden -z-10 pointer-events-none">
        <video autoplay muted loop playsinline class="w-full h-full object-cover">
            <source src="./src/video/login-bg.mp4" type="video/mp4">
        </video>
        <!-- Soft Tint Overlay for Form Contrast -->
        <div class="absolute inset-0 bg-slate-900/10 backdrop-brightness-[0.98]"></div>
    </div>

    <!-- Right-Aligned Form Container -->
    <div class="w-full max-w-md lg:max-w-[460px] relative z-10 my-auto">
        
        <!-- Top Branding Header -->
        <div class="text-center mb-5 space-y-1.5">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white shadow-lg shadow-blue-600/30 mb-2">
                <i data-lucide="cross" class="w-7 h-7"></i>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 drop-shadow-sm">
                JEEWAKA MEDICAL CENTER
            </h1>
            <p class="text-xs sm:text-sm text-slate-600 font-semibold drop-shadow-sm">Hospital Information System & Clinical Staff Portal</p>
        </div>

        <!-- Main White Glass Login Card -->
        <div class="login-card rounded-3xl p-6 sm:p-7 space-y-4 font-sans">

            <!-- Notifications / Error Banners -->
            <?php if (!empty($loginError)): ?>
                <div class="p-3.5 rounded-2xl bg-rose-50/95 border border-rose-200 text-rose-700 text-xs font-semibold flex items-center gap-3">
                    <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
                    <span><?php echo htmlspecialchars($loginError); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($timeoutNotice): ?>
                <div class="p-3.5 rounded-2xl bg-amber-50/95 border border-amber-200 text-amber-800 text-xs font-semibold flex items-center gap-3">
                    <i data-lucide="clock" class="w-4 h-4 text-amber-600 shrink-0"></i>
                    <span>Your session expired due to inactivity. Please log in again.</span>
                </div>
            <?php endif; ?>

            <form method="POST" id="loginForm" class="space-y-4">
                
                <!-- Credentials Section -->
                <div class="space-y-3.5">
                    <!-- Username / User Code -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5" for="uName">
                            User Name / User Code <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="user" class="w-4 h-4"></i>
                            </div>
                            <input 
                                type="text" 
                                name="uName" 
                                id="uName" 
                                required
                                placeholder="Enter staff user code or name..."
                                class="w-full pl-10 pr-4 py-2.5 bg-slate-50/90 border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white focus:border-blue-500 transition-all font-medium"
                            >
                        </div>
                    </div>

                    <!-- Password -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5" for="password">
                            Password <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="lock" class="w-4 h-4"></i>
                            </div>
                            <input 
                                type="password" 
                                name="password" 
                                id="password" 
                                required
                                placeholder="Enter system password..."
                                class="w-full pl-10 pr-10 py-2.5 bg-slate-50/90 border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white focus:border-blue-500 transition-all font-medium"
                            >
                            <button 
                                type="button" 
                                onclick="togglePasswordVisibility()"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors"
                                title="Toggle password visibility"
                            >
                                <i data-lucide="eye" id="eyeIcon" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Destination Portal Selector (100% User-Driven) -->
                <div class="pt-1">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2 text-center sm:text-left">
                        Select Destination Portal <span class="text-blue-600">*</span>
                    </label>

                    <div class="grid grid-cols-2 gap-3">

                        <!-- Option 1: REGISTRATION -->
                        <label class="cursor-pointer relative">
                            <input type="radio" name="flexRadioDefault" value="register" class="hidden portal-radio">
                            <div class="portal-card p-3 rounded-2xl border flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl bg-amber-100/80 text-amber-600 flex items-center justify-center shrink-0 portal-icon transition-all">
                                    <i data-lucide="user-check" class="w-4 h-4"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-bold text-slate-800 leading-tight truncate portal-title">REGISTRATION</div>
                                    <div class="text-[10px] text-slate-500 truncate">Patient's Check-in</div>
                                </div>
                                <div class="portal-check opacity-0 transform scale-75 transition-all text-blue-600">
                                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                </div>
                            </div>
                        </label>

                        <!-- Option 2: PHARMACY -->
                        <label class="cursor-pointer relative">
                            <input type="radio" name="flexRadioDefault" value="pharmacy" class="hidden portal-radio">
                            <div class="portal-card p-3 rounded-2xl border flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl bg-purple-100/80 text-purple-600 flex items-center justify-center shrink-0 portal-icon transition-all">
                                    <i data-lucide="pill" class="w-4 h-4"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-bold text-slate-800 leading-tight truncate portal-title">PHARMACY</div>
                                    <div class="text-[10px] text-slate-500 truncate">Dispensing Medicine</div>
                                </div>
                                <div class="portal-check opacity-0 transform scale-75 transition-all text-blue-600">
                                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                </div>
                            </div>
                        </label>

                        <!-- Option 3: CASHIER -->
                        <label class="cursor-pointer relative">
                            <input type="radio" name="flexRadioDefault" value="payments" class="hidden portal-radio">
                            <div class="portal-card p-3 rounded-2xl border flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl bg-emerald-100/80 text-emerald-600 flex items-center justify-center shrink-0 portal-icon transition-all">
                                    <i data-lucide="credit-card" class="w-4 h-4"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-bold text-slate-800 leading-tight truncate portal-title">CASHIER</div>
                                    <div class="text-[10px] text-slate-500 truncate">Receipts</div>
                                </div>
                                <div class="portal-check opacity-0 transform scale-75 transition-all text-blue-600">
                                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                </div>
                            </div>
                        </label>

                        <!-- Option 4: DASHBOARD -->
                        <label class="cursor-pointer relative">
                            <input type="radio" name="flexRadioDefault" value="dashboard" class="hidden portal-radio" checked>
                            <div class="portal-card p-3 rounded-2xl border flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl bg-blue-100/80 text-blue-600 flex items-center justify-center shrink-0 portal-icon transition-all">
                                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-bold text-slate-800 leading-tight truncate portal-title">DASHBOARD</div>
                                    <div class="text-[10px] text-slate-500 truncate">Admin Panel</div>
                                </div>
                                <div class="portal-check opacity-0 transform scale-75 transition-all text-blue-600">
                                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                </div>
                            </div>
                        </label>

                    </div>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button 
                        type="submit" 
                        id="submitBtn"
                        class="w-full py-3 px-6 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold text-xs sm:text-sm shadow-lg shadow-blue-600/30 hover:shadow-blue-600/40 transition-all flex items-center justify-center gap-2 group cursor-pointer"
                    >
                        <i data-lucide="log-in" class="w-4 h-4 group-hover:translate-x-0.5 transition-transform" id="btnIcon"></i>
                        <span id="btnText">Log In to System</span>
                    </button>
                </div>

            </form>
        </div>

        <!-- Footer Metadata -->
        <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-1.5 text-xs text-slate-600 font-semibold px-1">
            <div class="flex items-center gap-1.5 text-emerald-700 bg-white/80 backdrop-blur-sm px-3 py-1 rounded-full border border-slate-200/80">
                <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600"></i>
                <span>Role & Department Access Control</span>
            </div>
            <div class="bg-white/80 backdrop-blur-sm px-3 py-1 rounded-full border border-slate-200/80">
                © <?php echo date('Y'); ?> Jeewaka Medical Center
            </div>
        </div>

    </div>

    <!-- Scripts -->
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        const form = document.getElementById('loginForm');
        const btn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const btnIcon = document.getElementById('btnIcon');

        if (form) {
            form.addEventListener('submit', () => {
                btn.disabled = true;
                btnText.textContent = 'Authenticating...';
                btnIcon.setAttribute('data-lucide', 'loader-2');
                btnIcon.classList.add('animate-spin');
                if (typeof lucide !== 'undefined') lucide.createIcons();
            });
        }
      });

      function togglePasswordVisibility() {
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');
        if (!passwordInput || !eyeIcon) return;

        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            eyeIcon.setAttribute('data-lucide', 'eye-off');
        } else {
            passwordInput.type = 'password';
            eyeIcon.setAttribute('data-lucide', 'eye');
        }
        if (typeof lucide !== 'undefined') lucide.createIcons();
      }
    </script>
</body>
</html>
