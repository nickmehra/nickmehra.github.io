<?php
// Sends each website booking to the BlackSheep bookings service (Cloudflare Worker + D1), so the
// Studio Business app sees it and the booking calendar shows the slot as taken.
// No shared password: this site keeps its own signing key pair (ECDSA P-256) in the private folder and publishes only
// the public half at /booking-key.php; the service checks every request's signature against it.
require_once __DIR__ . '/bs-lib.php';
const BS_BOOKINGS_URL = 'https://bs-bookings.nic-mehra.workers.dev';

// ECDSA P-256 with OpenSSL (this host's PHP has no libsodium). The private key never leaves the private folder.
function bs_cf_key() {
  static $k = null; if ($k) return $k;
  $f = bs_dir() . '/booking-p256.pem';
  if (!is_file($f)) {
    $new = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
    if (!$new || !openssl_pkey_export($new, $pem) || file_put_contents($f, $pem, LOCK_EX) === false) throw new RuntimeException('cannot create booking key');
    @chmod($f, 0600);
  }
  $k = openssl_pkey_get_private((string)file_get_contents($f));
  if (!$k) throw new RuntimeException('cannot read booking key');
  return $k;
}
function bs_cf_public_spki_b64() {
  $pem = openssl_pkey_get_details(bs_cf_key())['key'];
  return preg_replace('~-----[^-]+-----|\s~', '', $pem);
}

// Best effort: a failure here never stops a booking (the emails have already gone out).
function bs_cf_push_booking(array $b) {
  if (!function_exists('curl_init')) return false;
  $body = json_encode($b, JSON_UNESCAPED_UNICODE);
  $ts = (string)time();
  if (!openssl_sign($ts . '.' . $body, $der, bs_cf_key(), OPENSSL_ALGO_SHA256)) return false;
  $sig = base64_encode($der);
  $ch = curl_init(BS_BOOKINGS_URL . '/bookings');
  curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-BS-TS: ' . $ts, 'X-BS-Sig: ' . $sig]]);
  $out = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  if ($code !== 200) @file_put_contents(bs_dir() . '/cloud-errors.log', date('c') . " $code " . substr((string)$out, 0, 200) . ' ' . ($b['ref'] ?? '') . "\n", FILE_APPEND);
  return $code === 200;
}
