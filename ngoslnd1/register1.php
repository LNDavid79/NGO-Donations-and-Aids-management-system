<?php
session_start();
require 'includes/config.php'; // Database connection (PDO)

// PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get POST data - no need for mysqli_real_escape_string with PDO prepared statements
    $role     = $_POST['role'];
    $name     = $_POST['name'];
    $email    = $_POST['email'];
    $password = $_POST['password'];
    $gender   = $_POST['gender'];
    $age      = (int)$_POST['age'];
    $phone    = $_POST['phone'] ?? null;
    $address  = $_POST['address'] ?? null;
    $country  = $_POST['country'] ?? null;

    // Basic validation
    if (empty($name) || empty($email) || empty($password) || empty($role) || empty($gender) || empty($age)) {
        $error = "All required fields must be filled.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        try {
            // Check if email already exists
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$email]);

            if ($check->rowCount() > 0) {
                $error = "Email already registered.";
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Generate verification token
                $token = bin2hex(random_bytes(32));

                // Insert user
                $stmt = $pdo->prepare("INSERT INTO users (role, name, email, password, gender, age, phone, address, country, verification_token) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                if ($stmt->execute([$role, $name, $email, $hashed_password, $gender, $age, $phone, $address, $country, $token])) {
                    // Send verification email
                    $verify_link = SITE_URL . "verify.php?token=" . $token;

                    $mail = new PHPMailer(true);
                    try {
                        // SMTP settings
                        $mail->isSMTP();
                        $mail->Host = SMTP_HOST;
                        $mail->SMTPAuth = true;
                        $mail->Username = 'leonelnoubarebayedavid@gmail.com';
                        $mail->Password = 'mvkr bhpe wpks flld';// Replace with your actual app password
                        $mail->SMTPSecure = 'ssl';
                        $mail->Port       = 465;
                        $mail->Timeout    = 30;

                        // Recipients
                        $mail->setFrom(SENDER_EMAIL, SENDER_NAME);
                        $mail->addAddress($email, $name);

                        // Content
                        $mail->isHTML(true);
                        $mail->Subject = 'leonelnoubarebayedavid@gmail.com - ' . SENDER_NAME;
                        $mail->Body    = "<p>Hello <strong>$name</strong>,</p>
                                        <p>Thank you for registering. Please click the link below to verify your account:</p>
                                        <p><a href='$verify_link'>$verify_link</a></p>
                                        <p>If you did not request this, please ignore this email.</p>";

                        $mail->send();
                        $success = "Registration successful! Please check your email to verify your account.";
                    } catch (Exception $e) {
                        $error = "Registration successful, but email could not be sent. Mailer Error: {$mail->ErrorInfo}";
                    }
                } else {
                    $error = "Error: Unable to register user.";
                }
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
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
    <style>
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            background-color: #f8f9fa;
        }
        .card {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .country-flag {
            width: 20px;
            margin-right: 8px;
        }
        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h3 class="text-center mb-0">Create Your Account</h3>
                        </div>
                        <div class="card-body p-4">
                            <?php if ($error): ?>
                                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                            <?php endif; ?>
                            
                            <?php if ($success): ?>
                                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                            <?php else: ?>
                                <form method="POST" id="registrationForm">
                                    <div class="row g-3">
                                        <!-- Personal Info -->
                                        <div class="col-md-6">
                                            <label for="name" class="form-label">Full Name</label>
                                            <input type="text" class="form-control" id="name" name="name" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="email" class="form-label">Email Address</label>
                                            <input type="email" class="form-control" id="email" name="email" required>
                                        </div>
                                        
                                        <!-- Password -->
                                        <div class="col-md-6">
                                            <label for="password" class="form-label">Password</label>
                                            <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="confirm_password" class="form-label">Confirm Password</label>
                                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                        </div>
                                        
                                        <!-- Demographics -->
                                        <div class="col-md-4">
                                            <label for="gender" class="form-label">Gender</label>
                                            <select class="form-select" id="gender" name="gender" required>
                                                <option value="" disabled selected>Select</option>
                                                <option value="male">Male</option>
                                                <option value="female">Female</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="age" class="form-label">Age</label>
                                            <input type="number" class="form-control" id="age" name="age" min="1" max="120" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="role" class="form-label">Register As</label>
                                            <select class="form-select" id="role" name="role" required>
                                                <option value="" disabled selected>Select Role</option>
                                                <option value="donor">Donor</option>
                                                <option value="field-agent">Field-agent</option>
                                                <option value="beneficiary">Refugee</option>
                                                <option value="volunteer">Volunteer</option>
                                            </select>
                                            <input type="hidden" id="country" name="country">
                                        </div>
                                        
                                        <!-- Country Display -->
                                        <div class="col-12" id="selectedCountryContainer" style="display:none;">
                                            <label class="form-label">Country of Origin:</label>
                                            <div class="d-flex align-items-center">
                                                <img id="selectedCountryFlag" src="" alt="" class="country-flag">
                                                <span id="selectedCountryDisplay" class="fw-bold"></span>
                                            </div>
                                        </div>
                                        
                                        <!-- Contact Info -->
                                        <div class="col-md-6">
                                            <label for="phone" class="form-label">Phone Number</label>
                                            <input type="tel" class="form-control" id="phone" name="phone">
                                        </div>
                                        <div class="col-md-6">
                                            <label for="address" class="form-label">Address</label>
                                            <input type="text" class="form-control" id="address" name="address">
                                        </div>
                                        
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-primary w-100 py-2">Register</button>
                                        </div>
                                    </div>
                                </form>
                                
                                <div class="text-center mt-3">
                                    <p>Already have an account? <a href="login.php">Login here</a></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Country Selection Modal -->
    <div class="modal fade" id="countryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Select Your Country of Origin</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="list-group">
                        <button type="button" class="list-group-item list-group-item-action country-option d-flex align-items-center" data-country="Cameroon">
                            <img src="https://flagcdn.com/16x12/cm.png" alt="Cameroon" class="country-flag me-2">
                            Cameroon
                        </button>
                        <button type="button" class="list-group-item list-group-item-action country-option d-flex align-items-center" data-country="Niger">
                            <img src="https://flagcdn.com/16x12/ne.png" alt="Niger" class="country-flag me-2">
                            Niger
                        </button>
                        <button type="button" class="list-group-item list-group-item-action country-option d-flex align-items-center" data-country="Nigeria">
                            <img src="https://flagcdn.com/16x12/ng.png" alt="Nigeria" class="country-flag me-2">
                            Nigeria
                        </button>
                        <button type="button" class="list-group-item list-group-item-action country-option d-flex align-items-center" data-country="Libya">
                            <img src="https://flagcdn.com/16x12/ly.png" alt="Libya" class="country-flag me-2">
                            Libya
                        </button>
                        <button type="button" class="list-group-item list-group-item-action country-option d-flex align-items-center" data-country="Sudan">
                            <img src="https://flagcdn.com/16x12/sd.png" alt="Sudan" class="country-flag me-2">
                            Sudan
                        </button>
                        <button type="button" class="list-group-item list-group-item-action country-option d-flex align-items-center" data-country="Central African Republic">
                            <img src="https://flagcdn.com/16x12/cf.png" alt="CAR" class="country-flag me-2">
                            Central African Republic
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Country data with flags
        const countryData = {
            'Cameroon': 'https://flagcdn.com/16x12/cm.png',
            'Niger': 'https://flagcdn.com/16x12/ne.png',
            'Nigeria': 'https://flagcdn.com/16x12/ng.png',
            'Libya': 'https://flagcdn.com/16x12/ly.png',
            'Sudan': 'https://flagcdn.com/16x12/sd.png',
            'Central African Republic': 'https://flagcdn.com/16x12/cf.png'
        };

        // Show modal when Refugee is selected
        document.getElementById('role').addEventListener('change', function() {
            if (this.value === 'beneficiary') {
                const modal = new bootstrap.Modal(document.getElementById('countryModal'));
                modal.show();
            } else {
                document.getElementById('selectedCountryContainer').style.display = 'none';
                document.getElementById('country').value = '';
            }
        });

        // Handle country selection
        document.querySelectorAll('.country-option').forEach(option => {
            option.addEventListener('click', function() {
                const country = this.getAttribute('data-country');
                document.getElementById('country').value = country;
                document.getElementById('selectedCountryDisplay').textContent = country;
                document.getElementById('selectedCountryFlag').src = countryData[country];
                document.getElementById('selectedCountryContainer').style.display = 'block';
                
                bootstrap.Modal.getInstance(document.getElementById('countryModal')).hide();
            });
        });

        // Form validation
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const role = document.getElementById('role').value;
            const country = document.getElementById('country').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return;
            }
            
            if (role === 'beneficiary' && !country) {
                e.preventDefault();
                alert('Please select your country of origin');
                new bootstrap.Modal(document.getElementById('countryModal')).show();
            }
        });
    </script>
</body>
</html>