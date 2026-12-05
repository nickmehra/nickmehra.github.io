<?php
// Sends each website booking to the BlackSheep bookings service (Cloudflare Worker + D1), so the
// Studio Business app sees it and the booking calendar shows the slot as taken.
// No shared password: this site keeps its own Ed25519 key pair in the private folder and publishes only
// the public half at /booking-key.php; the service checks every request's signature against it.
require_once __DIR__ . '/bs-lib.php';
const BS_BOOKINGS_URL = 'https://bs-bookings.nic-mehra.workers.dev';

function bs_cf_keypair() {
  static $kp = null; if ($kp) return $kp;
  $f = bs_dir() . '/booking-ed25519.key';
  if (!is_file($f) || strlen(trim((string)@file_get_contents($f))) !== SODIUM_CRYPTO_SIGN_KEYPAIRBYTES * 2) {
    if (file_put_contents($f, bin2hex(sodium_crypto_sign_keypair()), LOCK_EX) === false) throw new RuntimeException('cannot save booking key');
    @chmod($f, 0600);
  }
  return $kp = hex2bin(trim((string)file_get_contents($f)));
}
function bs_cf_public_b64() { return base64_encode(sodium_crypto_sign_publickey(bs_cf_keypair())); }

// Best effort: a failure here never stops a booking (the emails have already gone out).
function bs_cf_push_booking(array $b) {
  if (!function_exists('curl_init')) return false;
  $body = json_encode($b, JSON_UNESCAPED_UNICODE);
  $ts = (string)time();
  $sig = base64_encode(sodium_crypto_sign_detached($ts . '.' . $body, sodium_crypto_sign_secretkey(bs_cf_keypair())));
  $ch = curl_init(BS_BOOKINGS_URL . '/bookings');
  curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-BS-TS: ' . $ts, 'X-BS-Sig: ' . $sig]]);
  $out = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  if ($code !== 200) @file_put_contents(bs_dir() . '/cloud-errors.log', date('c') . " $code " . substr((string)$out, 0, 200) . ' ' . ($b['ref'] ?? '') . "\n", FILE_APPEND);
  return $code === 200;
}
