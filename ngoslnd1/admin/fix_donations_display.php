<?php
// Fix for admin donations display - Updated donations.php query section

// Replace the existing query in admin/donations.php around line 130 with this:
$query = "
    SELECT d.*, 
           u.name as donor_name, 
           u.email as donor_email, 
           c.name as campaign_name,
           d.paystack_reference,
           d.payment_gateway,
           d.is_monetary,
           d.image_path,
           d.image_paths
    FROM donations d 
    LEFT JOIN users u ON d.donor_id = u.id 
    LEFT JOIN campaigns c ON d.campaign_id = c.id 
    WHERE 1=1
";

// The rest of the query building logic remains the same...
?>