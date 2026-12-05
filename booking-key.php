<?php
// Public half of this website's booking signing key. Safe to publish: it can only check signatures, not make them.
require __DIR__ . '/bs-cloud.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');
echo json_encode(['ed25519' => bs_cf_public_b64()]);
