<?php
// Public half of this website's booking signing key. Safe to publish: it can only check signatures, not make them.
require __DIR__ . '/bs-cloud.php';
header('Content-Type: application/json; charset=utf-8');
try {
  $k = bs_cf_public_spki_b64();
  header('Cache-Control: public, max-age=300');
  echo json_encode(['p256_spki' => $k]);
} catch (Throwable $e) {
  http_response_code(503); header('Cache-Control: no-store');
  echo json_encode(['error' => 'key unavailable', 'kind' => get_class($e), 'openssl' => function_exists('openssl_pkey_new'), 'writable' => is_writable(bs_dir())]);
}
