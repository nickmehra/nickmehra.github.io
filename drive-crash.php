<?php
// Viatrix crash reports: when the app closes unexpectedly, the next time it opens it sends the technical report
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
if (!in_array($app, ['Viatrix', 'BlackSheep Nav'], true) || $report === '') bs_json(['ok' => false, 'error' => 'bad request'], 400);

// at most 40 reports an hour in total, so a crash loop on many phones can't flood the inbox
$rf = bs_dir() . '/crash-rate.json';
$now = time();
$hits = array_values(array_filter(bs_jread($rf) ?: [], function ($t) use ($now) { return $t > $now - 3600; }));
if (count($hits) >= 40) bs_json(['ok' => true, 'skipped' => true]);
$hits[] = $now; bs_jwrite($rf, $hits);

$first = '';
foreach (preg_split('~\R~', $report) as $l) { if (preg_match('~(Exception|Error)\b~', $l)) { $first = bs_clean($l, 120); break; } }

// Dec 24 2026 (Nick: "I am still constantly getting flooded with this"): "app closed unexpectedly" reports have no error line, and
// their first line carries the time and memory sizes, so the once-a-day rule of Dec 20 saw every repeat as a new crash. Now:
//  - builds before 940 are never emailed (they can only be fixed by updating), nor is Android clearing the app from the background
//  - the same fault (times, sizes and addresses taken out) is emailed at most once a week
//  - at most ONE email a day in total, whatever comes in; the next email says how many reports were held back
// Only fingerprints and counts are kept here, never a report (as the privacy page says).
const VX_FIRST_BUILD = 940;
$build = (int)(preg_match('~(\d+)\s*$~', $ver, $m) ? $m[1] : 0);
$records = preg_match_all('~^=== .*$~m', $report, $mm) ? $mm[0] : [];
$real = array_filter($records, function ($l) {
  return !(strpos($l, 'KILLED (low memory)') !== false && preg_match('~importance=(\d+)~', $l, $i) && (int)$i[1] > 125); });
$ordinary = $records && !$real && $first === '';
$fault = $first !== '' ? $first : ($real ? preg_replace('~ at .*$~', '', reset($real)) : mb_substr($report, 0, 120));
$sig = sha1(preg_replace('~0x[0-9a-f]+|\d+~i', '#', $fault));
$lock = fopen(bs_dir() . '/crash-mail.lock', 'c'); if ($lock) flock($lock, LOCK_EX);
$sf = bs_dir() . '/crash-mail.json';
$st = bs_jread($sf) ?: [];
$st = ['last' => (int)($st['last'] ?? 0), 'held' => (int)($st['held'] ?? 0),
  'seen' => array_filter((array)($st['seen'] ?? []), function ($t) use ($now) { return $t > $now - 7 * 86400; })];
$why = $build < VX_FIRST_BUILD ? 'old build' : ($ordinary ? 'ordinary' : (isset($st['seen'][$sig]) ? 'repeat' : ($st['last'] > $now - 86400 ? 'one a day' : '')));
if ($why !== '') { $st['held']++; bs_jwrite($sf, $st); bs_json(['ok' => true, 'skipped' => $why]); }
$held = $st['held'];
$st['seen'][$sig] = $now; $st['last'] = $now; $st['held'] = 0;
bs_jwrite($sf, $st);
if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
$subject = "Viatrix crash · $ver · " . ($first ?: ($real ? trim(preg_replace('~^=== | at .*$~', '', reset($real))) : 'app closed unexpectedly'));
$meta = "App: $app $ver\nPhone: $model\nAndroid: $android\nReceived: " . date('D M j, Y g:i a T') . "\n";
if ($held) $meta .= "Held back since the last email: $held (repeats, old builds and ordinary background shutdowns)\n";
$inner = '<p><b>Viatrix closed unexpectedly on a phone.</b> The report below is technical only.</p>'
  . '<pre style="white-space:pre-wrap;font:12px/1.4 Consolas,monospace;background:#f4f4f2;padding:14px;border-radius:8px">'
  . htmlspecialchars($meta . "\n" . $report, ENT_QUOTES, 'UTF-8') . '</pre>';
$ok = bs_mail(BS_OWNER_EMAIL, $subject, bs_email_shell('Crash report', $inner), $meta . "\n" . $report);
bs_json(['ok' => (bool)$ok]);
