<?php
// src/sms.php
// Simple SMS function — you can connect to Twilio, Africa’s Talking, etc.
function send_sms($to, $message) {
    // Example: Twilio API call (pseudo)
    // $sid = 'your_twilio_sid';
    // $token = 'your_twilio_token';
    // $from = '+1234567890';
    // $url = "https://api.twilio.com/2010-04-01/Accounts/$sid/Messages.json";
    //
    // $data = http_build_query([
    //     'To' => $to,
    //     'From' => $from,
    //     'Body' => $message
    // ]);
    //
    // $ch = curl_init($url);
    // curl_setopt($ch, CURLOPT_USERPWD, "$sid:$token");
    // curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    // curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // $res = curl_exec($ch);
    // curl_close($ch);

    // For testing, just log the message
    $log = __DIR__ . '/../sms_log.txt';
    file_put_contents($log, date('Y-m-d H:i:s') . " | To: $to | $message\n", FILE_APPEND);
    return true;
}
