<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Check if config file exists and include it
if (!file_exists('includes/config.php')) {
    die("Configuration file not found. Please check includes/config.php");
}

require 'includes/config.php'; 

// Check if PHPMailer is available
$phpmailerAvailable = false;
$phpmailerMethod = 'none';

try {
    // First try Composer autoload
    if (file_exists('vendor/autoload.php')) {
        require 'vendor/autoload.php';
        $phpmailerAvailable = true;
        $phpmailerMethod = 'composer';
    } 
    // Fallback: manual loading if PHPMailer exists in expected location
    else if (file_exists('PHPMailer/src/PHPMailer.php')) {
        require 'PHPMailer/src/Exception.php';
        require 'PHPMailer/src/PHPMailer.php';
        require 'PHPMailer/src/SMTP.php';
        $phpmailerAvailable = true;
        $phpmailerMethod = 'manual';
    }
} catch (Exception $e) {
    error_log("PHPMailer load failed: " . $e->getMessage());
}

// Force HTTPS (if available)
if (empty($_SERVER['HTTPS']) && (!defined('SITE_URL') || SITE_URL === 'https://')) {
    header("Location: https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
    exit();
}

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';

// Rate Limiting (3 attempts per 5 mins)
$ip = $_SERVER['REMOTE_ADDR'];
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND timestamp > NOW() - INTERVAL 5 MINUTE");
    $stmt->execute([$ip]);
    if ($stmt->fetchColumn() >= 3) {
        $error = "Too many attempts. Try again later.";
    }
} catch (PDOException $e) {
    error_log("Rate limiting error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF Token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid form submission.";
    } else {
        // Sanitize Inputs
        $role     = isset($_POST['role']) ? htmlspecialchars($_POST['role']) : '';
        $name     = isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '';
        $email    = isset($_POST['email']) ? filter_var($_POST['email'], FILTER_SANITIZE_EMAIL) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $gender   = isset($_POST['gender']) ? htmlspecialchars($_POST['gender']) : '';
        $age      = isset($_POST['age']) ? (int)$_POST['age'] : 0;
        $phone    = isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '';
        $address  = isset($_POST['address']) ? htmlspecialchars($_POST['address']) : '';
        $country  = isset($_POST['country']) ? htmlspecialchars($_POST['country']) : '';

        // Validation
        if (empty($name) || empty($email) || empty($password) || empty($role) || empty($gender) || empty($age)) {
            $error = "All required fields must be filled.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format.";
        } elseif (strlen($password) < 8) {
            $error = "Password must be at least 8 characters.";
        } elseif (!isset($_POST['confirm_password']) || $_POST['password'] !== $_POST['confirm_password']) {
            $error = "Passwords do not match.";
        } else {
            try {
                // Check if email exists
                $stmt = $pdo->prepare("SELECT id, is_verified FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user) {
                    if ($user['is_verified'] == 0) {
                        // Resend verification if unverified
                        $token = bin2hex(random_bytes(32));
                        $updateToken = $pdo->prepare("UPDATE users SET verification_token = ? WHERE id = ?");
                        $updateToken->execute([$token, $user['id']]);
                    } else {
                        $error = "Email already registered. <a href='login.php'>Log in</a> instead.";
                    }
                } else {
                    // Register new user
                    $token = bin2hex(random_bytes(32));
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

                    $stmt = $pdo->prepare("INSERT INTO users (role, name, email, password, gender, age, phone, address, country, verification_token, is_verified) 
                                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
                    $stmt->execute([$role, $name, $email, $hashed_password, $gender, $age, $phone, $address, $country, $token]);
                }

                if (empty($error)) {
                    // Send verification email if PHPMailer is available
                    $site_url = defined('SITE_URL') ? SITE_URL : 'https://' . $_SERVER['HTTP_HOST'];
                    $verify_link = $site_url . "../verify.php?token=" . $token;

                    if ($phpmailerAvailable) {
                        try {
                            // Create PHPMailer instance based on loading method
                            if ($phpmailerMethod === 'composer') {
                                $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                            } else {
                                $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                            }
                            
                            // Server settings
                            $mail->isSMTP();
                            $mail->Host       = 'smtp.gmail.com';
                            $mail->SMTPAuth   = true;
                            $mail->Username   = 'leonelnoubarebayedavid@gmail.com';
                            $mail->Password   = 'mvkr bhpe wpks flld';
                            $mail->SMTPSecure = 'ssl';
                            $mail->Port       = 465;
                            $mail->Timeout    = 30;

                            // Recipients
                            $mail->setFrom('leonelnoubarebayedavid@gmail.com', 'Toumai NGO');
                            $mail->addAddress($email, $name);
                            $mail->addReplyTo('leonelnoubarebayedavid@gmail.com', 'Toumai NGO');

                            // Content
                            $mail->isHTML(true);
                            $mail->Subject = 'leonelnoubarebayedavid@gmail.com - Toumai NGO';
                            $mail->Body    = "
                                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                                    <h2 style='color: #2c3e50;'>Hello $name!</h2>
                                    <p>Thank you for registering with Toumai NGO as a " . ucfirst(str_replace('_', ' ', $role)) . ".</p>
                                    <p>Please click the button below to verify your email address:</p>
                                    <div style='text-align: center; margin: 30px 0;'>
                                        <a href='$verify_link' style='background: #3498db; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                                            Verify Email Address
                                        </a>
                                    </div>
                                    <p>Or copy and paste this link in your browser:</p>
                                    <p style='background: #f8f9fa; padding: 10px; border-radius: 5px; word-break: break-all;'>
                                        <code>$verify_link</code>
                                    </p>
                                    <p>If you did not create an account, please ignore this email.</p>
                                    <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;'>
                                    <p style='color: #666; font-size: 12px;'>
                                        Toumai NGO - Making a Difference in Communities<br>
                                        Email: leonelnoubarebayedavid@gmail.com
                                    </p>
                                </div>
                            ";
                            
                            // Alternative body for non-HTML mail user
                            $mail->AltBody = "Hello $name!\n\nThank you for registering with Toumai NGO as a " . ucfirst(str_replace('_', ' ', $role)) . ".\n\nPlease verify your email by visiting this link: $verify_link\n\nIf you did not create an account, please ignore this email.";

                            // Send email
                            if ($mail->send()) {
                                $success = "Registration successful! Verification email sent to $email. Please check your inbox (including spam folder).";
                            } else {
                                throw new Exception("Mailer Error: " . $mail->ErrorInfo);
                            }
                        } catch (Exception $e) {
                            // If email fails, still show success with manual verification link
                            $success = "Registration successful! However, we couldn't send the verification email. Please use this link to verify your account: 
                                        <br><a href='$verify_link' style='color: #007bff;'>$verify_link</a>
                                        <br><small>Error: " . $e->getMessage() . "</small>";
                            error_log("Email sending failed: " . $e->getMessage());
                        }
                    } else {
                        // PHPMailer not available - show manual verification link
                        $success = "Registration successful! Please use this link to verify your account: 
                                    <br><a href='$verify_link' style='color: #007bff;'>$verify_link</a>";
                    }
                }
            } catch (PDOException $e) {
                $error = "Database error. Please try again.";
                error_log("PDO Error: " . $e->getMessage());
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --accent: #e74c3c;
            --light: #ecf0f1;
            --dark: #2c3e50;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .auth-container {
            width: 100%;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            overflow: hidden;
        }
        
        .card-header {
            background: linear-gradient(to right, var(--primary), var(--secondary));
            color: white;
            padding: 25px;
            text-align: center;
        }
        
        .card-body {
            padding: 30px;
            background-color: #fff;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            padding: 12px 15px;
            border: 2px solid #ddd;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.25);
        }
        
        .btn-primary {
            background: linear-gradient(to right, var(--primary), var(--secondary));
            border: none;
            padding: 12px;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.15);
        }
        
        .country-flag {
            width: 30px;
            height: 20px;
            object-fit: cover;
            margin-right: 10px;
            border: 1px solid #ddd;
            border-radius: 3px;
        }
        
        .country-item {
            cursor: pointer;
            transition: all 0.3s;
            border-radius: 8px;
            padding: 12px 15px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            border: 1px solid #eee;
        }
        
        .country-item:hover {
            background-color: rgba(52, 152, 219, 0.1);
            transform: translateY(-2px);
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }
        
        .country-item.selected {
            background-color: rgba(52, 152, 219, 0.2);
            border-left: 4px solid var(--secondary);
        }
        
        .selected-country {
            display: flex;
            align-items: center;
            padding: 15px;
            background: linear-gradient(to right, rgba(52, 152, 219, 0.1), rgba(142, 68, 173, 0.1));
            border-radius: 8px;
            margin-top: 20px;
            border: 1px dashed var(--secondary);
        }
        
        .country-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 12px;
            margin-top: 15px;
        }
        
        .password-strength {
            height: 5px;
            margin-top: 8px;
            border-radius: 5px;
            background: #eee;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0;
            transition: width 0.3s;
            border-radius: 5px;
        }
        
        .progress-weak {
            background-color: #e74c3c;
        }
        
        .progress-medium {
            background-color: #f39c12;
        }
        
        .progress-strong {
            background-color: #2ecc71;
        }
        
        .step-progress {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }
        
        .step-progress::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 2px;
            background: #ddd;
            transform: translateY(-50%);
            z-index: 1;
        }
        
        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: white;
            border: 2px solid #ddd;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            position: relative;
            z-index: 2;
        }
        
        .step.active {
            background: var(--secondary);
            color: white;
            border-color: var(--secondary);
        }
        
        @media (max-width: 768px) {
            .card-body {
                padding: 20px;
            }
            
            .country-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-10 col-lg-9">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="mb-0"><i class="fas fa-user-plus me-2"></i>Create Your Account</h3>
                            <p class="mb-0">Join Toumai NGO in making a difference</p>
                        </div>
                        <div class="card-body p-4">
                            <?php if ($error): ?>
                                <div class="alert alert-danger d-flex align-items-center" role="alert">
                                    <i class="fas fa-exclamation-circle me-2"></i>
                                    <div><?= $error ?></div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($success): ?>
                                <div class="alert alert-success" role="alert">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-check-circle me-2"></i>
                                        <div><?= $success ?></div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="step-progress">
                                    <div class="step active">1</div>
                                    <div class="step">2</div>
                                    <div class="step">3</div>
                                </div>
                                
                                <form method="POST" id="registrationForm">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <div class="row g-4">
                                        <!-- Personal Info -->
                                        <div class="col-md-6">
                                            <label for="name" class="form-label"><i class="fas fa-user me-1"></i> Full Name</label>
                                            <input type="text" class="form-control" id="name" name="name" value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="email" class="form-label"><i class="fas fa-envelope me-1"></i> Email Address</label>
                                            <input type="email" class="form-control" id="email" name="email" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" required>
                                        </div>
                                        
                                        <!-- Password -->
                                        <div class="col-md-6">
                                            <label for="password" class="form-label"><i class="fas fa-lock me-1"></i> Password</label>
                                            <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                                            <div class="password-strength">
                                                <div class="password-strength-bar" id="passwordStrengthBar"></div>
                                            </div>
                                            <small class="form-text text-muted">Must be at least 8 characters</small>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="confirm_password" class="form-label"><i class="fas fa-lock me-1"></i> Confirm Password</label>
                                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                            <div id="passwordMatch" class="mt-2"></div>
                                        </div>
                                        
                                        <!-- Demographics -->
                                        <div class="col-md-4">
                                            <label for="gender" class="form-label"><i class="fas fa-venus-mars me-1"></i> Gender</label>
                                            <select class="form-select" id="gender" name="gender" required>
                                                <option value="" disabled selected>Select</option>
                                                <option value="male" <?= (isset($_POST['gender']) && $_POST['gender'] == 'male') ? 'selected' : '' ?>>Male</option>
                                                <option value="female" <?= (isset($_POST['gender']) && $_POST['gender'] == 'female') ? 'selected' : '' ?>>Female</option>
                               
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="age" class="form-label"><i class="fas fa-birthday-cake me-1"></i> Age</label>
                                            <input type="number" class="form-control" id="age" name="age" min="1" max="120" value="<?= isset($_POST['age']) ? htmlspecialchars($_POST['age']) : '' ?>" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="role" class="form-label"><i class="fas fa-user-tag me-1"></i> Register As</label>
                                            <select class="form-select" id="role" name="role" required>
                                                <option value="" disabled selected>Select Role</option>
                                                <option value="donor" <?= (isset($_POST['role']) && $_POST['role'] == 'donor') ? 'selected' : '' ?>>Donor</option>
                
                                            </select>
                                        </div>
                                        
                                        <!-- Country Selection (Initially Hidden) -->
                                        <div class="col-12" id="countrySelection" style="display: none;">
                                            <hr>
                                            <h5 class="mb-3"><i class="fas fa-globe-africa me-2"></i>Select Your Country of Origin</h5>
                                            <div class="country-grid">
                                                <div class="country-item" data-country="Sudan" data-code="SD">
                                                    <img src="https://flagcdn.com/w40/sd.png" class="country-flag" alt="Sudan Flag">
                                                    <span>Sudan</span>
                                                </div>
                                                <div class="country-item" data-country="Central African Republic" data-code="CF">
                                                    <img src="https://flagcdn.com/w40/cf.png" class="country-flag" alt="CAR Flag">
                                                    <span>Central African Republic</span>
                                                </div>
                                                <div class="country-item" data-country="Cameroon" data-code="CM">
                                                    <img src="https://flagcdn.com/w40/cm.png" class="country-flag" alt="Cameroon Flag">
                                                    <span>Cameroon</span>
                                                </div>
                                                <div class="country-item" data-country="Niger" data-code="NE">
                                                    <img src="https://flagcdn.com/w40/ne.png" class="country-flag" alt="Niger Flag">
                                                    <span>Niger</span>
                                                </div>
                                                <div class="country-item" data-country="Nigeria" data-code="NG">
                                                    <img src="https://flagcdn.com/w40/ng.png" class="country-flag" alt="Nigeria Flag">
                                                    <span>Nigeria</span>
                                                </div>
                                                <div class="country-item" data-country="Libya" data-code="LY">
                                                    <img src="https://flagcdn.com/w40/ly.png" class="country-flag" alt="Libya Flag">
                                                    <span>Libya</span>
                                                </div>
                                            </div>
                                            
                                            <div class="selected-country" id="selectedCountryContainer" style="display: none;">
                                                <img id="selectedCountryFlag" src="" alt="" class="country-flag">
                                                <span id="selectedCountryDisplay"></span>
                                                <input type="hidden" name="country" id="countryInput" value="<?= isset($_POST['country']) ? htmlspecialchars($_POST['country']) : '' ?>">
                                            </div>
                                        </div>
                                        
                                        <!-- Contact Info -->
                                        <div class="col-md-6">
                                            <label for="phone" class="form-label"><i class="fas fa-phone me-1"></i> Phone Number</label>
                                            <input type="tel" class="form-control" id="phone" name="phone" value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label for="address" class="form-label"><i class="fas fa-home me-1"></i> Address</label>
                                            <input type="text" class="form-control" id="address" name="address" value="<?= isset($_POST['address']) ? htmlspecialchars($_POST['address']) : '' ?>">
                                        </div>
                                        
                                        <div class="col-12 mt-4">
                                            <button type="submit" class="btn btn-primary w-100 py-3">
                                                <i class="fas fa-user-plus me-2"></i> Register Now
                                            </button>
                                        </div>
                                        
                                        <div class="col-12 text-center">
                                            <p class="mb-0">Already have an account? <a href="login.php" class="text-decoration-none">Log in here</a></p>
                                        </div>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const roleSelect = document.getElementById('role');
            const countrySelection = document.getElementById('countrySelection');
            const countryItems = document.querySelectorAll('.country-item');
            const selectedCountryContainer = document.getElementById('selectedCountryContainer');
            const selectedCountryFlag = document.getElementById('selectedCountryFlag');
            const selectedCountryDisplay = document.getElementById('selectedCountryDisplay');
            const countryInput = document.getElementById('countryInput');
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            const passwordStrengthBar = document.getElementById('passwordStrengthBar');
            const passwordMatch = document.getElementById('passwordMatch');
            
            // Show/hide country selection based on role
            roleSelect.addEventListener('change', function() {
                if (this.value === 'beneficiary') {
                    countrySelection.style.display = 'block';
                } else {
                    countrySelection.style.display = 'none';
                    selectedCountryContainer.style.display = 'none';
                    countryInput.value = '';
                    
                    // Remove selection highlights
                    countryItems.forEach(item => {
                        item.classList.remove('selected');
                    });
                }
            });
            
            // Handle country selection
            countryItems.forEach(item => {
                item.addEventListener('click', function() {
                    const country = this.getAttribute('data-country');
                    const code = this.getAttribute('data-code');
                    
                    // Update selected country display
                    selectedCountryFlag.src = `https://flagcdn.com/w40/${code.toLowerCase()}.png`;
                    selectedCountryDisplay.textContent = country;
                    countryInput.value = country;
                    selectedCountryContainer.style.display = 'flex';
                    
                    // Highlight selected country
                    countryItems.forEach(i => {
                        i.classList.remove('selected');
                    });
                    this.classList.add('selected');
                });
            });
            
            // Password strength indicator
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                
                if (password.length >= 8) strength += 25;
                if (password.match(/[a-z]+/)) strength += 25;
                if (password.match(/[A-Z]+/)) strength += 25;
                if (password.match(/[0-9]+/)) strength += 25;
                
                passwordStrengthBar.style.width = strength + '%';
                
                if (strength < 50) {
                    passwordStrengthBar.className = 'password-strength-bar progress-weak';
                } else if (strength < 75) {
                    passwordStrengthBar.className = 'password-strength-bar progress-medium';
                } else {
                    passwordStrengthBar.className = 'password-strength-bar progress-strong';
                }
            });
            
            // Password match checking
            confirmPasswordInput.addEventListener('input', function() {
                if (this.value !== passwordInput.value) {
                    passwordMatch.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle"></i> Passwords do not match</span>';
                } else {
                    passwordMatch.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Passwords match</span>';
                }
            });
            
            // Form validation
            document.getElementById('registrationForm').addEventListener('submit', function(e) {
                if (roleSelect.value === 'beneficiary' && !countryInput.value) {
                    e.preventDefault();
                    alert('Please select your country of origin');
                    return false;
                }
            });

            // Initialize form state based on existing POST data
            <?php if (isset($_POST['role']) && $_POST['role'] === 'beneficiary'): ?>
                countrySelection.style.display = 'block';
                <?php if (isset($_POST['country']) && !empty($_POST['country'])): ?>
                    // Find and select the country that was previously selected
                    const previousCountry = "<?= $_POST['country'] ?>";
                    countryItems.forEach(item => {
                        if (item.getAttribute('data-country') === previousCountry) {
                            item.click();
                        }
                    });
                <?php endif; ?>
            <?php endif; ?>
        });
    </script>
</body>
</html>