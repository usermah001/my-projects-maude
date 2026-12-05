<?php
// payments/test-remita.php
// SIMPLE TEST SCRIPT - DO NOT USE IN PRODUCTION WITHOUT VERIFICATION

// 1. YOUR CREDENTIALS (Use DEMO keys first)
$merchantId = 'YOUR_MERCHANT_ID';
$apiKey     = 'YOUR_API_KEY';
$serviceTypeId = 'YOUR_SERVICE_TYPE_ID';

// 2. DEMO URL (Change to https://login.remita.net for Live)
$baseUrl = 'https://remitademo.net';

// 3. PAYMENT DATA
$amount = 50000; // Example: 50,000 Naira (Half payment)
$orderId = 'TEST-' . time(); // Unique ID for this transaction
$payerName = 'Test Student';
$payerEmail = 'student@example.com';
$payerPhone = '08012345678';

// 4. GENERATE HASH (Remita requires SHA512)
// Order: merchantId + serviceTypeId + orderId + amount + apiKey
$apiHash = hash('sha512', $merchantId . $serviceTypeId . $orderId . $amount . $apiKey);

// 5. PREPARE REQUEST
$url = $baseUrl . '/remita/exapp/api/v1/send/api/echannelsvc/merchant/api/paymentinit';
$payload = [
    "serviceTypeId" => $serviceTypeId,
    "amount" => number_format($amount, 2, '.', ''),
    "orderId" => $orderId,
    "payerName" => $payerName,
    "payerEmail" => $payerEmail,
    "payerPhone" => $payerPhone,
    "description" => "School Fees Test Payment"
];

$headers = [
    'Content-Type: application/json',
    'Authorization: remitaConsumerKey=' . $merchantId . ',remitaConsumerToken=' . $apiHash
];

// 6. CALL REMITA API
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => $headers,
    CURLOPT_POSTFIELDS => json_encode($payload)
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// 7. OUTPUT RESULT
echo "<h2>Remita Test Result</h2>";
echo "<p><strong>HTTP Code:</strong> $httpCode</p>";
echo "<p><strong>Raw Response:</strong> <pre>$response</pre></p>";

if ($httpCode == 200) {
    $result = json_decode($response, true);
    // The RRR is usually inside the response
    echo "<h3>Success! Your RRR is: " . ($result['RRR'] ?? 'Not Found') . "</h3>";
    echo "<p>You can now use this RRR to test the payment page.</p>";
} else {
    echo "<h3 style='color:red;'>Error generating RRR. Check your credentials.</h3>";
}
?>