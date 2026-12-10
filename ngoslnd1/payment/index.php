<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial donation</title>
</head>
<body>
    <h2>Make a financial donation</h2>
    <form action="checkout.php" method="POST">
        <label for="amount">Donation Amount (USD):</label>
        <input type="number" id="amount" name="amount" min="1" required>
        <br><br>
        <button type="submit">Donate</button>
</body>
</html>