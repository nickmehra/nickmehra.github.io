<?php
// BlackSheep Drive crash reports: when the app closes unexpectedly, the next time it opens it sends the technical report
// here and it is emailed to the developer inbox so the problem can be fixed. Only technical details are accepted
// (app version, phone model, Android version and the error trace); nothing is stored on this server.
require_once __DIR__ . '/bs-lib.php';
date_default_timezone_set('America/Toronto');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') bs_json(['ok' => false, 'error' => 'POST only'], 405);
$in = bs_input();
$app = bs_clean($in['app'] ?? '', 40);
$ver = bs_clean($in['version'] ?? '', 20);
$model = bs_clean($in['model'] ?? '', 60);
$android = bs_clean($in['android'] ?? '', 20);
$report = mb_substr((string)($in['report'] ?? ''), 0, 16000);
if ($app !== 'BlackSheep Drive' || $report === '') bs_json(['ok' => false, 'error' => 'bad request'], 400);

// at most 40 reports an hour in total, so a crash loop on many phones can't flood the inbox
$rf = bs_dir() . '/crash-rate.json';
$now = time();
$hits = array_values(array_filter(bs_jread($rf) ?: [], function ($t) use ($now) { return $t > $now - 3600; }));
if (count($hits) >= 40) bs_json(['ok' => true, 'skipped' => true]);
$hits[] = $now; bs_jwrite($rf, $hits);

$first = '';
foreach (preg_split('~\R~', $report) as $l) { if (preg_match('~(Exception|Error)\b~', $l)) { $first = bs_clean($l, 120); break; } }
$subject = "BlackSheep Drive crash · $ver · " . ($first ?: 'app closed unexpectedly');
$meta = "App: $app $ver\nPhone: $model\nAndroid: $android\nReceived: " . date('D M j, Y g:i a T') . "\n";
$inner = '<p><b>BlackSheep Drive closed unexpectedly on a phone.</b> The report below is technical only.</p>'
  . '<pre style="white-space:pre-wrap;font:12px/1.4 Consolas,monospace;background:#f4f4f2;padding:14px;border-radius:8px">'
  . htmlspecialchars($meta . "\n" . $report, ENT_QUOTES, 'UTF-8') . '</pre>';
$ok = bs_mail(BS_OWNER_EMAIL, $subject, bs_email_shell('Crash report', $inner), $meta . "\n" . $report);
bs_json(['ok' => (bool)$ok]);
