<?php
$conn = new mysqli("localhost", "root", "", "pos_system");
if ($conn->connect_error) die("Connection failed");

$id = intval($_GET['id']);

$stmt = $conn->prepare("
    SELECT w.*, s.name as service_name, s.duration, t.name as therapist_name 
    FROM walk_in_transactions w
    LEFT JOIN services s ON w.service_id = s.id
    LEFT JOIN therapists t ON w.therapist_id = t.id
    WHERE w.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$trans = $result->fetch_assoc();

if (!$trans) {
    echo "Transaction not found";
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Receipt #<?php echo $id; ?></title>
  <style>
    body { font-family: 'Courier New', monospace; max-width: 300px; margin: 0 auto; padding: 20px; }
    .header { text-align: center; border-bottom: 2px dashed #000; padding-bottom: 10px; margin-bottom: 10px; }
    .header h1 { margin: 0; font-size: 18px; }
    .header p { margin: 5px 0; font-size: 12px; }
    .details { margin: 15px 0; }
    .row { display: flex; justify-content: space-between; margin: 5px 0; font-size: 14px; }
    .total { border-top: 2px dashed #000; padding-top: 10px; margin-top: 10px; font-weight: bold; font-size: 18px; }
    .footer { text-align: center; margin-top: 20px; font-size: 12px; border-top: 2px dashed #000; padding-top: 10px; }
    @media print { body { margin: 0; } }
  </style>
</head>
<body onload="window.print()">
  <div class="header">
    <h1>PAMPER & RELAX SPA</h1>
    <p>123 Wellness Avenue</p>
    <p>Tel: (02) 1234-5678</p>
  </div>

  <div class="details">
    <div class="row">
      <span>Receipt #:</span>
      <span><?php echo str_pad($id, 6, '0', STR_PAD_LEFT); ?></span>
    </div>
    <div class="row">
      <span>Date:</span>
      <span><?php echo date('M d, Y', strtotime($trans['created_at'])); ?></span>
    </div>
    <div class="row">
      <span>Time:</span>
      <span><?php echo date('g:i A', strtotime($trans['created_at'])); ?></span>
    </div>
    <div class="row">
      <span>Customer:</span>
      <span><?php echo $trans['customer_name'] ?: 'Walk-in'; ?></span>
    </div>
    <div class="row">
      <span>Therapist:</span>
      <span><?php echo $trans['therapist_name'] ?: 'Any Available'; ?></span>
    </div>
  </div>

  <div class="details">
    <div class="row">
      <span><?php echo $trans['service_name']; ?></span>
      <span>₱<?php echo number_format($trans['amount'], 2); ?></span>
    </div>
    <?php if ($trans['duration']): ?>
    <div class="row">
      <span style="font-size: 12px; color: #666;">Duration: <?php echo $trans['duration']; ?> hr(s)</span>
      <span></span>
    </div>
    <?php endif; ?>
  </div>

  <div class="total">
    <div class="row">
      <span>TOTAL:</span>
      <span>₱<?php echo number_format($trans['amount'], 2); ?></span>
    </div>
    <div class="row" style="font-size: 14px; font-weight: normal;">
      <span>Payment:</span>
      <span><?php echo strtoupper($trans['payment_method']); ?></span>
    </div>
  </div>

  <div class="footer">
    <p>Thank you for visiting!</p>
    <p>We hope to see you again.</p>
  </div>
</body>
</html>
<?php $conn->close(); ?>