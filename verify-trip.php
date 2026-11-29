<?php
// Public check for a BlackSheep Drive trip summary: the link printed on the PDF carries the summary's figures and a
// signature. If they match, this page shows the original figures; if anything was changed, it says so.
// Nothing is stored or looked up: the proof is the signature.
require_once __DIR__ . '/trip-summary.php';
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
$t = bs_trip_check($_GET['d'] ?? '', $_GET['s'] ?? '');
$e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Verify a trip summary · BlackSheep Digital Works</title>
<style>
body{margin:0;background:#0A0B0D;color:#EDEBE5;font:18px/1.55 Georgia,serif}
.w{max-width:760px;margin:0 auto;padding:28px 20px 60px}
.k{font:600 12px/1 Arial,sans-serif;letter-spacing:.28em;text-transform:uppercase;color:#B3121B}
h1{font-weight:normal;font-size:30px;margin:10px 0 18px}
.ok,.bad{border-radius:14px;padding:16px 18px;margin:0 0 22px;font:600 18px/1.4 Arial,sans-serif}
.ok{background:#0f2a1e;border:1px solid #34D399;color:#A7F3D0}.bad{background:#2a1214;border:1px solid #F06A70;color:#FECACA}
table{width:100%;border-collapse:collapse;background:#121419;border-radius:14px;overflow:hidden}
td{padding:12px 16px;border-bottom:1px solid #22252c;vertical-align:top}td:first-child{font:600 12px/1.6 Arial,sans-serif;letter-spacing:.12em;text-transform:uppercase;color:#C9A86A;width:34%}
.s{margin-top:22px}.m{color:#9aa0aa;font-size:14px;margin-top:22px}
</style></head><body><div class="w">
<div class="k">BlackSheep Digital Works · BlackSheep Drive</div>
<h1>Trip summary verification</h1>
<?php if (!$t): ?>
<div class="bad">This summary could not be verified. The link is incomplete, or the summary was changed after it was issued.</div>
<p class="m">Only the exact figures issued by BlackSheep Drive pass this check. Ask the driver for the original PDF or a fresh summary.</p>
<?php else: ?>
<div class="ok">Verified original · code <?= $e(bs_trip_code_id($t['_sig'])) ?> · issued <?= $e(date('M j, Y g:i A T', (int)$t['issued'])) ?></div>
<p>These are the figures as issued. If a PDF shows anything different, it was changed after it was issued.</p>
<table><tr><td>Trip</td><td><?= $e($t['title']) ?></td></tr><tr><td>Date</td><td><?= $e($t['date']) ?></td></tr>
<?php foreach ($t['rows'] as $r): ?><tr><td><?= $e($r[0] ?? '') ?></td><td><?= $e($r[1] ?? '') ?></td></tr><?php endforeach; ?>
</table>
<?php if (!empty($t['stops'])): ?><table class="s"><?php foreach ($t['stops'] as $s): ?><tr><td><?= $e($s[0] ?? '') ?></td><td><?= $e($s[1] ?? '') ?><br><span style="color:#9aa0aa;font-size:15px"><?= $e($s[2] ?? '') ?></span></td></tr><?php endforeach; ?></table><?php endif; ?>
<p class="m">Mileage is measured by the phone's GPS along the roads driven and can differ from a vehicle odometer. Fuel and battery figures are estimates. The trip purpose is entered by the driver. This check confirms only that the figures haven't changed since the summary was issued, not that they are accurate. It is not tax, legal or accounting advice.</p>
<?php endif; ?>
</div></body></html>
