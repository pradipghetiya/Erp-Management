<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERP Management System - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f5f7fb; min-height: 100vh; display: flex; align-items: center; }
        .auth-wrapper { width: 100%; }
        .auth-card { background: #fff; border: 1px solid #eef0f5; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(16, 24, 40, 0.06); }
        .brand-panel { background: linear-gradient(135deg, #5b86e5 0%, #36d1dc 100%); color: #fff; height: 100%; display: flex; align-items: center; justify-content: center; padding: 40px 24px; }
        .brand-inner { text-align: center; }
        .brand-logo { width: 72px; height: 72px; border-radius: 50%; background: rgba(255,255,255,0.2); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 16px; }
        .brand-title { font-weight: 700; letter-spacing: 0.5px; }
        .brand-sub { opacity: 0.9; font-size: 0.95rem; }
        .form-panel { padding: 32px; }
        .form-title { font-weight: 700; color: #1f2937; }
        .form-sub { color: #6b7280; }
        .form-control { border-radius: 10px; border: 1.5px solid #e5e7eb; padding: 12px 14px; }
        .form-control:focus { border-color: #5b86e5; box-shadow: 0 0 0 0.2rem rgba(91,134,229,0.15); }
        .input-group-text { background: #f8fafc; border: 1.5px solid #e5e7eb; border-right: 0; }
        .btn-login { background: #5b86e5; border: none; border-radius: 10px; padding: 12px; font-weight: 600; }
        .btn-login:hover { background: #4f7ae0; }
        .muted { color: #6b7280; }
        .footer-note { color: #9aa3af; font-size: 0.85rem; }
        @media (max-width: 991.98px) {
            .brand-panel { min-height: 140px; }
        }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <div class="container py-4 py-md-5">
            <div class="row justify-content-center">
                <div class="col-12 col-lg-10">
                    <div class="auth-card">
                        <div class="row g-0">
                            <div class="col-12 col-lg-5 brand-panel">
                                <div class="brand-inner">
                                    <div class="brand-logo">
                                        <i class="fas fa-industry fa-lg"></i>
                                    </div>
                                    <h4 class="brand-title mb-1">ERP Management System</h4>
                                    <div class="brand-sub">Secure access to your company operations</div>
                                </div>
                            </div>
                            <div class="col-12 col-lg-7">
                                <div class="form-panel">
                                    <div class="mb-3">
                                        <h4 class="form-title mb-1">Welcome back</h4>
                                        <div class="form-sub">Sign in to continue to your dashboard</div>
                                    </div>
                                    <?php if (isset($_GET['error'])): ?>
                                        <div class="alert alert-danger" role="alert">
                                            <?php echo htmlspecialchars($_GET['error']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <form id="loginForm" method="POST" action="login_process.php">
                                        <div class="mb-3">
                                            <label for="username" class="form-label">Username</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                                <input type="text" class="form-control" id="username" name="username" autocomplete="username" required>
                                            </div>
                                            <div class="invalid-feedback" id="username-error"></div>
                                        </div>
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <label for="password" class="form-label mb-0">Password</label>
                                                <a href="#" class="small text-decoration-none" onclick="event.preventDefault(); alert('Please contact admin to reset password.');">Forgot password?</a>
                                            </div>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                                <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
                                                <button class="btn btn-outline-secondary" type="button" id="togglePassword"><i class="far fa-eye"></i></button>
                                            </div>
                                            <div class="invalid-feedback" id="password-error"></div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" value="1" id="rememberMe">
                                                <label class="form-check-label" for="rememberMe">Remember me</label>
                                            </div>
                                            <span class="muted small">v1.0</span>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-login w-100">
                                            <i class="fas fa-sign-in-alt me-2"></i>Sign in
                                        </button>
                                    </form>
                                    <div class="mt-4 text-center footer-note">
                                        © <?php echo date('Y'); ?> Your Company Name. All rights reserved.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            
            // Frontend validation
            let isValid = true;
            
            if (username.length < 3) {
                document.getElementById('username-error').textContent = 'Username must be at least 3 characters';
                document.getElementById('username').classList.add('is-invalid');
                isValid = false;
            } else {
                document.getElementById('username').classList.remove('is-invalid');
            }
            
            if (password.length < 6) {
                document.getElementById('password-error').textContent = 'Password must be at least 6 characters';
                document.getElementById('password').classList.add('is-invalid');
                isValid = false;
            } else {
                document.getElementById('password').classList.remove('is-invalid');
            }
            
            if (isValid) {
                this.submit();
            }
        });

        // Show / hide password
        document.getElementById('togglePassword').addEventListener('click', function() {
            const pwd = document.getElementById('password');
            const isPwd = pwd.getAttribute('type') === 'password';
            pwd.setAttribute('type', isPwd ? 'text' : 'password');
            this.innerHTML = isPwd ? '<i class="far fa-eye-slash"></i>' : '<i class="far fa-eye"></i>';
        });
    </script>
</body>
</html>
