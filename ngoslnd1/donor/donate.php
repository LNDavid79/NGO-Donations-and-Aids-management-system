<?php
require_once '../includes/config.php';// Ensure config is loaded
$secretKey = PAYSTACK_SECRET_KEY; // Use the constant from config.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Donate — Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="card shadow p-4 mx-auto" style="max-width: 500px;">
        <h4 class="text-center mb-4 text-success">💚 Support Toumai NGO</h4>
         <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
        </a>
        <form id="paymentForm">
            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" id="name" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" id="email" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Amount (GHS)</label>
                <input type="number" id="amount" class="form-control" min="1" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Select Bank</label>
                <select id="bank" class="form-select" required>
                    <option value="">-- Select Bank --</option>
                    <option value="absa">Absa Bank Ghana</option>
                    <option value="ecobank">Ecobank</option>
                    <option value="fidelity">Fidelity Bank</option>
                    <option value="zenith">Zenith Bank</option>
                    <option value="gtbank">GTBank</option>
                    <option value="access">Access Bank</option>
                </select>
            </div>

            <button type="submit" class="btn btn-success w-100">Donate Now</button>
        </form>
    </div>
</div>

<script src="https://js.paystack.co/v1/inline.js"></script>
<script>
const paymentForm = document.getElementById('paymentForm');
paymentForm.addEventListener("submit", payWithPaystack, false);

function payWithPaystack(e) {
    e.preventDefault();
    const handler = PaystackPop.setup({
        key: '',
        email: document.getElementById("email").value,
        amount: document.getElementById("amount").value * 100,
        currency: 'GHS',
        ref: 'TOUMAI_' + Math.floor((Math.random() * 1000000000) + 1),
        metadata: {
            custom_fields: [
                {
                    display_name: "Donor Name",
                    variable_name: "donor_name",
                    value: document.getElementById("name").value
                },
                {
                    display_name: "Selected Bank",
                    variable_name: "bank_name",
                    value: document.getElementById("bank").value
                }
            ]
        },
        callback: function(response) {
            window.location = '../donor/verify_payment.php?reference=' + response.reference;
        },
        onClose: function() {
            alert('Payment window closed.');
        }
    });
    handler.openIframe();
}
</script>
</body>
</html>