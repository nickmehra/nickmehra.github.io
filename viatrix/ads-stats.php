<?php
// Viatrix ad totals (Dec 12 2026). The app sends, once a day, how many times each ad was passed ("v") and tapped ("t").
// Nothing else is accepted or kept: no account, device ID, IP address, location or time of day.
// POST {"app":"viatrix","day":"YYYY-MM-DD","totals":{"<ad id>":{"v":N,"t":N}}} -> {"ok":true}
header("Content-Type: application/json");
header("Cache-Control: no-store");
if ($_SERVER["REQUEST_METHOD"] !== "POST") { http_response_code(405); echo '{"ok":false}'; exit; }
$raw = file_get_contents("php://input", false, null, 0, 20000);
$in = json_decode((string)$raw, true);
if (!is_array($in) || ($in["app"] ?? "") !== "viatrix" || !preg_match('~^\d{4}-\d{2}-\d{2}$~', $in["day"] ?? "") || !is_array($in["totals"] ?? null)) {
  http_response_code(400); echo '{"ok":false}'; exit;
}
$day = $in["day"];
if (strtotime($day) < time() - 8 * 86400 || strtotime($day) > time() + 86400) { http_response_code(400); echo '{"ok":false}'; exit; }
$dir = dirname(__DIR__, 2) . "/site-private/viatrix-ads";
if (!is_dir($dir) && !@mkdir($dir, 0750, true)) { http_response_code(500); echo '{"ok":false}'; exit; }
if (!is_file(dirname($dir) . "/.htaccess")) @file_put_contents(dirname($dir) . "/.htaccess", "Require all denied\n");
$fh = @fopen($dir . "/" . $day . ".json", "c+");
if (!$fh) { http_response_code(500); echo '{"ok":false}'; exit; }
flock($fh, LOCK_EX);
$cur = json_decode((string)stream_get_contents($fh), true) ?: [];
$n = 0;
foreach ($in["totals"] as $id => $t) {
  if (++$n > 200 || !preg_match('~^[A-Za-z0-9_\-]{1,40}$~', (string)$id) || !is_array($t)) continue;
  foreach (["v", "t"] as $k) {
    $add = max(0, min(5000, (int)($t[$k] ?? 0)));   // one phone can't add more than this a day
    $cur[$id][$k] = ($cur[$id][$k] ?? 0) + $add;
  }
}
ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($cur)); fflush($fh);
flock($fh, LOCK_UN); fclose($fh);
echo '{"ok":true}';
