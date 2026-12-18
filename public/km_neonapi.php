<?php
// TEMP: call Neon API from inside Render container (network may differ).
header('Content-Type: text/plain; charset=utf-8');
$key = 'napi_m6npsynwpdts9udiuy6bl0ouv0d9xwxls2gshf6w9t901hv6d16gcbj1q13jap49';
$ch = curl_init('https://api.neon.tech/v2/projects');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $key],
    CURLOPT_TIMEOUT        => 20,
]);
$r = curl_exec($ch);
$err = curl_error($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "http=$code err=$err\n";
echo substr((string) $r, 0, 3000) . "\n";
