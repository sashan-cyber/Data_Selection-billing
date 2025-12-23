<?php
// Start session for potential future use
session_start();

// Define package prices
$packagePrices = [
    'basic' => 760,
    'webLite' => 1520,
    'anyBlast' => 2340,
    'familyPlan' => 3790
];

// Define package names for display
$packageNames = [
    'basic' => 'Basic Package',
    'webLite' => 'Web Lite Package',
    'anyBlast' => 'Any Blast Package',
    'familyPlan' => 'Family Plan'
];

// Define extra GB rates
$extraGBRates = [
    ['min' => 1, 'max' => 4, 'rate' => 100],
    ['min' => 5, 'max' => 19, 'rate' => 85],
    ['min' => 20, 'max' => 49, 'rate' => 75],
    ['min' => 50, 'max' => PHP_INT_MAX, 'rate' => 60]
];

// Get form data
$customerName = htmlspecialchars($_POST['customerName'] ?? '');
$customerId = htmlspecialchars($_POST['customerId'] ?? '');
$connectionType = $_POST['connectionType'] ?? 'normal';
$package = $_POST['package'] ?? '';
$extraGB = intval($_POST['extraGB'] ?? 0);

// Validate required fields
$errors = [];

if (empty($customerName)) $errors[] = "Customer Name is required";
if (empty($customerId)) $errors[] = "Customer ID is required";
if (empty($package) || !isset($packagePrices[$package])) $errors[] = "Please select a valid package";
if ($extraGB < 0) $errors[] = "Extra GB cannot be negative";

// If there are errors, show them
if (!empty($errors)) {
    echo "<!DOCTYPE html>
    <html>
    <head>
        <title>Error - NetConnect ISP</title>
        <link rel='stylesheet' href='style.css'>
        <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>
    </head>
    <body>
        <div class='container'>
            <div class='error-card'>
                <h2><i class='fas fa-exclamation-triangle'></i> Form Submission Error</h2>
                <div class='error-list'>
                    <ul>";
    foreach ($errors as $error) {
        echo "<li><i class='fas fa-times-circle'></i> $error</li>";
    }
    echo "          </ul>
                </div>
                <a href='index.html' class='btn btn-primary'><i class='fas fa-arrow-left'></i> Go Back</a>
            </div>
        </div>
    </body>
    </html>";
    exit;
}

// Calculate package cost
$packageCost = $packagePrices[$package];
$packageName = $packageNames[$package];

// Calculate extra GB cost
$extraCost = 0;
$extraGBRemaining = $extraGB;
$extraGBBreakdown = [];

foreach ($extraGBRates as $tier) {
    if ($extraGBRemaining <= 0) break;
    
    $tierRange = $tier['max'] - $tier['min'] + 1;
    if ($tier['min'] == 50) {
        $tierRange = PHP_INT_MAX; // For "50 GB upwards"
    }
    
    $gbInThisTier = min($extraGBRemaining, $tierRange);
    if ($gbInThisTier > 0) {
        $tierCost = $gbInThisTier * $tier['rate'];
        $extraCost += $tierCost;
        $extraGBBreakdown[] = [
            'gb' => $gbInThisTier,
            'rate' => $tier['rate'],
            'cost' => $tierCost,
            'range' => ($tier['min'] == 50) ? '50+ GB' : "{$tier['min']}-{$tier['max']} GB"
        ];
        $extraGBRemaining -= $gbInThisTier;
    }
}

// Calculate fiber rental
$fiberRental = ($connectionType == 'fiber') ? 760 : 0;
$connectionTypeName = ($connectionType == 'fiber') ? 'Fiber Connection' : 'Normal Connection';

// Calculate total
$subtotal = $packageCost + $extraCost;
$total = $subtotal + $fiberRental;

// Generate invoice number
$invoiceNumber = 'INV-' . date('Ymd') . '-' . strtoupper(substr($customerId, 0, 5));
$invoiceDate = date('F j, Y');
$dueDate = date('F j, Y', strtotime('+30 days'));

// Generate bill summary HTML
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bill Summary - NetConnect ISP</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        .invoice-container {
            max-width: 1000px;
            margin: 2rem auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .invoice-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .invoice-body {
            padding: 2rem;
        }
        
        .customer-info, .bill-summary, .breakdown {
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .bill-table {
            width: 100%;
            border-collapse: collapse;
            margin: 1rem 0;
        }
        
        .bill-table th {
            background: #667eea;
            color: white;
            padding: 1rem;
            text-align: left;
        }
        
        .bill-table td {
            padding: 1rem;
            border-bottom: 1px solid #dee2e6;
        }
        
        .total-row {
            font-weight: bold;
            background: #e3f2fd;
        }
        
        .invoice-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }
        
        .print-btn {
            background: #28a745;
        }
        
        .print-btn:hover {
            background: #218838;
        }
        
        @media print {
            .no-print {
                display: none;
            }
            .invoice-container {
                box-shadow: none;
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header class="header">
            <div class="logo">
                <i class="fas fa-wifi"></i>
                <h1>NetConnect<span>ISP</span></h1>
            </div>
            <p class="tagline">Internet Usage Bill Summary</p>
        </header>

        <div class="invoice-container">
            <div class="invoice-header">
                <h2><i class="fas fa-file-invoice"></i> INTERNET USAGE BILL</h2>
                <div class="invoice-meta">
                    <p>Invoice Number: <?php echo $invoiceNumber; ?></p>
                    <p>Date: <?php echo $invoiceDate; ?></p>
                </div>
            </div>

            <div class="invoice-body">
                <!-- Customer Information -->
                <div class="customer-info">
                    <h3><i class="fas fa-user"></i> Customer Information</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Customer Name:</span>
                            <span class="info-value"><?php echo $customerName; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Customer ID:</span>
                            <span class="info-value"><?php echo $customerId; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Connection Type:</span>
                            <span class="info-value"><?php echo $connectionTypeName; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Package Selected:</span>
                            <span class="info-value"><?php echo $packageName; ?></span>
                        </div>
                    </div>
                </div>

                <!-- Bill Summary -->
                <div class="bill-summary">
                    <h3><i class="fas fa-receipt"></i> Bill Summary</h3>
                    <table class="bill-table">
                        <thead>
                            <tr>
                                <th>Description</th>
                                <th>Amount (Rs.)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Package Rental (<?php echo $packageName; ?>)</td>
                                <td><?php echo number_format($packageCost); ?>.00</td>
                            </tr>
                            <?php if ($extraGB > 0): ?>
                            <tr>
                                <td>Extra Data Usage (<?php echo $extraGB; ?> GB)</td>
                                <td><?php echo number_format($extraCost); ?>.00</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($fiberRental > 0): ?>
                            <tr>
                                <td>Fiber Connection Rental</td>
                                <td><?php echo number_format($fiberRental); ?>.00</td>
                            </tr>
                            <?php endif; ?>
                            <tr class="total-row">
                                <td><strong>TOTAL AMOUNT DUE</strong></td>
                                <td><strong>Rs. <?php echo number_format($total); ?>.00</strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Extra GB Breakdown -->
                <?php if ($extraGB > 0): ?>
                <div class="breakdown">
                    <h3><i class="fas fa-calculator"></i> Extra GB Usage Breakdown</h3>
                    <table class="bill-table">
                        <thead>
                            <tr>
                                <th>Usage Range</th>
                                <th>GB Used</th>
                                <th>Rate per GB</th>
                                <th>Amount (Rs.)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($extraGBBreakdown as $item): ?>
                            <tr>
                                <td><?php echo $item['range']; ?></td>
                                <td><?php echo $item['gb']; ?> GB</td>
                                <td>Rs. <?php echo $item['rate']; ?>.00</td>
                                <td><?php echo number_format($item['cost']); ?>.00</td>
                            </tr>
                            <?php endforeach; ?>
                            <tr class="total-row">
                                <td colspan="3"><strong>Total Extra GB Cost</strong></td>
                                <td><strong>Rs. <?php echo number_format($extraCost); ?>.00</strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <!-- Example Calculation -->
                <div class="example-box" style="margin-top: 2rem; padding: 1rem; background: #e8f4fd; border-radius: 8px; border-left: 4px solid #2196F3;">
                    <h4><i class="fas fa-lightbulb"></i> Calculation Example</h4>
                    <p><strong>For 54 extra GB calculation:</strong></p>
                    <p>(4 × 100) + (15 × 85) + (30 × 75) + (5 × 60) = Rs. 4,225</p>
                </div>

                <!-- Payment Information -->
                <div class="payment-info" style="margin-top: 2rem; padding: 1.5rem; background: #f0f7ff; border-radius: 10px;">
                    <h3><i class="fas fa-credit-card"></i> Payment Information</h3>
                    <p><strong>Due Date:</strong> <?php echo $dueDate; ?></p>
                    <p><strong>Payment Methods:</strong> Online Banking | Credit/Debit Card | Bank Transfer</p>
                    <p><strong>Late Payment Fee:</strong> 5% of total amount after due date</p>
                </div>

                <!-- Actions -->
                <div class="invoice-actions no-print">
                    <button onclick="window.print()" class="btn print-btn">
                        <i class="fas fa-print"></i> Print Bill
                    </button>
                    <a href="index.html" class="btn btn-primary">
                        <i class="fas fa-calculator"></i> New Calculation
                    </a>
                </div>
            </div>
        </div>

        <footer class="footer">
            <p>© 2024 NetConnect ISP. All rights reserved.</p>
            <p>This is a computer generated bill. No signature required.</p>
        </footer>
    </div>

    <script>
        // Auto-print option (can be enabled if needed)
        // window.onload = function() {
        //     setTimeout(function() {
        //         window.print();
        //     }, 1000);
        // };
    </script>
</body>
</html>