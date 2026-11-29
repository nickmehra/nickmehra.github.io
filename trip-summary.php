<?php
// BlackSheep Drive trip summaries: the driver verifies their email once (6-digit code), then the app sends a finished
// trip and this emails it back as a BlackSheep Digital Works letterhead PDF. Nothing about the trip is stored here:
// the PDF is built in memory, emailed, and discarded.
require_once __DIR__ . '/bs-lib.php';
date_default_timezone_set('America/Toronto');   // issue times on summaries and the verify page: Eastern time, zone shown

/** canonical signed payload: exactly what the PDF shows, plus when it was issued */
function bs_trip_payload($t) {
  $clean = function ($a, $n, $m) { $o = []; foreach (array_slice(is_array($a) ? $a : [], 0, $n) as $r) { if (!is_array($r)) continue; $o[] = array_map(function ($x) use ($m) { return bs_clean((string)$x, $m); }, array_slice(array_values($r), 0, 3)); } return $o; };
  return ['v' => 1, 'title' => bs_clean($t['title'] ?? 'Your trip', 90), 'date' => bs_clean($t['date'] ?? '', 60),
    'rows' => $clean($t['rows'] ?? [], 30, 100), 'stops' => $clean($t['stops'] ?? [], 40, 100), 'issued' => time()];
}
function bs_trip_sig($json) { return hash_hmac('sha256', 'trip-verify|' . $json, bs_secret()); }
function bs_b64u($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function bs_trip_verify_url($json, $sig) { return bs_base() . '/verify-trip.php?d=' . bs_b64u(gzdeflate($json, 9)) . '&s=' . substr($sig, 0, 32); }
function bs_trip_code_id($sig) { return strtoupper(implode('-', str_split(substr($sig, 0, 12), 4))); }

function bs_trip_token($email) { return hash_hmac('sha256', 'trip-summary|' . strtolower($email), bs_secret()); }

function bs_trip_code_send($email) {
  bs_codes_gc();
  $code = (string)random_int(100000, 999999);
  bs_jwrite(bs_code_file($email), ['h' => hash_hmac('sha256', $code, bs_secret() . '|code|' . $email), 'exp' => time() + BS_CODE_TTL, 'tries' => 0]);
  $inner = '<p>Your BlackSheep Drive verification code is:</p><p style="font:600 34px/1.2 Georgia,serif;letter-spacing:.3em;margin:18px 0">' . $code . '</p>'
    . '<p>Enter it in the app to receive your trip summaries by email. It works once and expires in 15 minutes.</p>'
    . '<p><b>This is a one-time check.</b> Once this address is confirmed, the app remembers it on your phone and sends every trip summary you ask for to this address, until you change it in the app under Settings &gt; Trip summary. You won\'t need a code again for this address.</p>'
    . '<p>If you didn\'t ask for it, you can ignore this email.</p>';
  return bs_mail($email, "Your BlackSheep Drive code: $code", bs_email_shell('Verify your email', $inner), "Your BlackSheep Drive code is $code. It expires in 15 minutes. This is a one-time check: once confirmed, the app remembers this address on your phone and sends your trip summaries here until you change it in Settings > Trip summary.\n");
}

/** $t = ['title' => 'To ...', 'date' => '...', 'rows' => [[label, value], ...], 'stops' => [[time, name, detail], ...]] */
function bs_trip_pdf($t, $sig = '', $url = '') {
  // pages fill top to bottom; anything that doesn't fit continues on the next page (nothing is ever dropped).
  // The disclaimer and the verification box go at the bottom of the last page.
  $W = 612; $H = 792; $ops = []; $done = [];
  $txt = function ($x, $y, $size, $s, $font = 'F1', $rgb = '0.1 0.1 0.11') use (&$ops) { $ops[] = "BT /$font $size Tf $rgb rg $x $y Td (" . bs_pdf_text($s) . ") Tj ET"; };
  $rect = function ($x, $y, $w, $h, $rgb) use (&$ops) { $ops[] = "$rgb rg $x $y $w $h re f"; };
  $line = function ($x1, $y, $x2, $rgb = '0.85 0.84 0.8', $w = 0.6) use (&$ops) { $ops[] = "$rgb RG $w w $x1 $y m $x2 $y l S"; };
  $logo = __DIR__ . '/img/logo-quote.jpg'; $hasLogo = is_file($logo);
  $footer = function () use ($rect, $txt, $W) { $rect(0, 0, $W, 40, '0.04 0.043 0.05'); $txt(48, 16, 9, 'blacksheepdigitalworks.ca  -  BlackSheep Drive', 'F1', '0.85 0.85 0.85'); };
  $rect(0, $H - 118, $W, 118, '0.04 0.043 0.05'); $rect(0, $H - 121, $W, 3, '0.7 0.07 0.106');
  if ($hasLogo) $ops[] = "q 104 0 0 97 48 " . ($H - 108) . " cm /Im1 Do Q";
  $txt(170, $H - 52, 20, 'TRIP SUMMARY', 'F2', '0.93 0.92 0.89');
  $txt(170, $H - 72, 10, 'BlackSheep Digital Works  -  BlackSheep Drive', 'F1', '0.66 0.68 0.7');
  $txt(170, $H - 90, 10, bs_clean($t['date'] ?? '', 60), 'F1', '0.85 0.85 0.85');
  $y = $H - 160; $bottom = 60;
  $next = function () use (&$ops, &$done, &$y, $H, $W, $rect, $txt, $footer, $t) {
    $footer(); $done[] = $ops; $ops = [];
    $rect(0, $H - 50, $W, 50, '0.04 0.043 0.05'); $rect(0, $H - 53, $W, 3, '0.7 0.07 0.106');
    $txt(48, $H - 32, 12, 'TRIP SUMMARY (continued)  -  ' . bs_clean($t['title'] ?? '', 60), 'F2', '0.93 0.92 0.89');
    $y = $H - 84;
  };
  $room = function ($need) use (&$y, $bottom, $next) { if ($y - $need < $bottom) $next(); };
  $txt(48, $y, 16, bs_clean($t['title'] ?? 'Your trip', 90), 'F2'); $y -= 26;
  foreach ((is_array($t['rows'] ?? null) ? $t['rows'] : []) as $r) {
    if (!is_array($r) || count($r) < 2) continue;
    $room(21);
    $txt(48, $y, 8.5, strtoupper(bs_clean($r[0], 40)), 'F2', '0.6 0.07 0.1');
    $txt(200, $y, 11, bs_clean($r[1], 90)); $y -= 7; $line(48, $y, $W - 48); $y -= 14;
  }
  $stops = is_array($t['stops'] ?? null) ? $t['stops'] : [];
  if ($stops) {
    $room(40); $y -= 6; $txt(48, $y, 8.5, 'STOPS ON THE WAY', 'F2', '0.6 0.07 0.1'); $y -= 18;
    foreach ($stops as $s) {
      if (!is_array($s)) continue;
      $room(32);
      $txt(48, $y, 10.5, bs_clean($s[0] ?? '', 20), 'F2'); $txt(120, $y, 10.5, bs_clean($s[1] ?? '', 70)); $y -= 13;
      if (!empty($s[2])) { $txt(120, $y, 8.5, bs_clean($s[2], 100), 'F1', '0.4 0.4 0.42'); $y -= 13; }
      $y -= 4;
    }
  }
  // disclaimer + verification: need ~185 pt at the bottom of the last page
  $disc = 'This summary is a convenience record created by the BlackSheep Drive app from the GPS of the phone it ran on. It is provided as is, '
    . 'to help with record keeping, and is not guaranteed to be complete or error free. Distances are measured by GPS along the roads driven and can '
    . 'differ from a vehicle odometer, for example after weak signal, tunnels or a phone that was switched off. Fuel and battery figures are estimates '
    . 'based on typical consumption, not measurements. The trip purpose is entered by the driver, who is responsible for it. This document is not tax, '
    . 'legal or accounting advice and is not an official odometer or logbook record; check what records your tax authority or employer requires '
    . '(for example a contemporaneous logbook) with a qualified professional. The verification code confirms only that the figures have not changed '
    . 'since this summary was issued, not that they are accurate. BlackSheep Digital Works is not responsible for decisions or claims based on it.';
  if ($y < 250) $next();
  $dy = 226;
  $txt(48, $dy, 8, 'DISCLAIMER', 'F2', '0.6 0.07 0.1'); $dy -= 12;
  foreach (str_split_words($disc, 128) as $dl) { $txt(48, $dy, 7.2, $dl, 'F1', '0.35 0.35 0.38'); $dy -= 9.5; }
  if ($sig) {
    $rect(48, 70, $W - 96, 34, '0.95 0.94 0.92');
    $txt(56, 90, 8.5, 'VERIFICATION  ' . bs_trip_code_id($sig) . '   Issued ' . date('M j, Y g:i A T', $t['issued'] ?? time()), 'F2', '0.6 0.07 0.1');
    $txt(56, 77, 8, 'Verify this summary online (click here). Any change to this document makes it fail verification.', 'F1', '0.2 0.2 0.22');
  }
  $txt(48, 52, 8, 'Generated by BlackSheep Drive.', 'F1', '0.45 0.45 0.48');
  $footer(); $done[] = $ops;
  // assemble: 1 catalog, 2 pages, 4-5 fonts, 7 logo, 8 link, 10+ pages and their contents
  $n = count($done); $objs = []; $kids = [];
  for ($i = 0; $i < $n; $i++) $kids[] = (10 + $i * 2) . ' 0 R';
  $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
  $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $n . ' >>';
  $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
  $objs[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
  if ($hasLogo) { $jpg = file_get_contents($logo); $sz = getimagesize($logo);
    $objs[7] = "<< /Type /XObject /Subtype /Image /Width {$sz[0]} /Height {$sz[1]} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($jpg) . " >>\nstream\n$jpg\nendstream"; }
  if ($url) $objs[8] = '<< /Type /Annot /Subtype /Link /Rect [48 70 ' . ($W - 48) . ' 104] /Border [0 0 0] /A << /S /URI /URI (' . str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $url) . ') >> >>';
  foreach ($done as $i => $pops) {
    $stream = implode("\n", $pops); $pg = 10 + $i * 2;
    $annot = ($url && $i === $n - 1) ? ' /Annots [8 0 R]' : '';
    $objs[$pg] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 $W $H] /Resources << /Font << /F1 4 0 R /F2 5 0 R >>" . ($hasLogo ? ' /XObject << /Im1 7 0 R >>' : '') . " >> /Contents " . ($pg + 1) . " 0 R$annot >>";
    $objs[$pg + 1] = "<< /Length " . strlen($stream) . " >>\nstream\n$stream\nendstream";
  }
  ksort($objs);
  $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n"; $off = [];
  foreach ($objs as $i => $o) { $off[$i] = strlen($out); $out .= "$i 0 obj\n$o\nendobj\n"; }
  $x = strlen($out); $size = max(array_keys($objs)) + 1;
  $out .= "xref\n0 $size\n0000000000 65535 f \n";
  for ($i = 1; $i < $size; $i++) $out .= isset($off[$i]) ? sprintf("%010d 00000 n \n", $off[$i]) : "0000000000 65535 f \n";
  $out .= "trailer\n<< /Size $size /Root 1 0 R /Info << /Title (" . bs_pdf_text('BlackSheep Drive trip summary') . ") /Author (BlackSheep Digital Works) >> >>\nstartxref\n$x\n%%EOF";
  return $out;
}

function bs_trip_api($act, $in) {
  $email = strtolower(bs_clean($in['email'] ?? '', 120));
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) bs_json(['error' => 'Please enter a valid email address.'], 422);
  if ($act === 'trip_code') {
    if (!bs_pow_ok($in['pow'] ?? null)) bs_json(['error' => 'Please try again.'], 422);
    if (!bs_rate_ok('codes', 60, 3600)) bs_json(['error' => 'Too many codes requested right now.'], 429);
    if (is_file(bs_code_file($email)) && filemtime(bs_code_file($email)) > time() - 45) bs_json(['error' => 'A code was just sent. Please wait a minute.'], 429);
    if (!bs_trip_code_send($email)) bs_json(['error' => 'We could not send the code.'], 500);
    bs_json(['ok' => true]);
  }
  if ($act === 'trip_verify') {
    $r = bs_code_check($email, $in['code'] ?? '');
    if ($r !== 'ok') bs_json(['error' => ['wrong' => 'That code doesn\'t match.', 'expired' => 'That code has expired.', 'locked' => 'Too many tries. Request a new code.'][$r]], 422);
    bs_json(['ok' => true, 'token' => bs_trip_token($email)]);
  }
  // trip_send
  if (!hash_equals(bs_trip_token($email), (string)($in['token'] ?? ''))) bs_json(['error' => 'Please verify your email again.'], 401);
  if (!bs_rate_ok('trip-summary', 300, 3600)) bs_json(['error' => 'Too many summaries right now. Try again later.'], 429);
  $t0 = $in['trip'] ?? null; if (!is_array($t0)) bs_json(['error' => 'Missing trip.'], 422);
  // signed: the verify link shows the original figures; an edited PDF no longer matches them. Nothing is stored here.
  $t = bs_trip_payload($t0); $json = json_encode($t, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); $sig = bs_trip_sig($json);
  $url = bs_trip_verify_url($json, $sig);
  $pdf = bs_trip_pdf($t, $sig, $url);
  if ($act === 'trip_pdf') bs_json(['ok' => true, 'pdf' => base64_encode($pdf), 'code' => bs_trip_code_id($sig)]);
  $title = bs_clean($t['title'] ?? 'Your trip', 90); $date = bs_clean($t['date'] ?? '', 60);
  $inner = '<p>Your trip summary is attached as a PDF.</p><p><b>' . htmlspecialchars($title) . '</b><br>' . htmlspecialchars($date) . '</p>'
    . '<p>Verification ' . bs_trip_code_id($sig) . ': <a href="' . htmlspecialchars($url) . '" style="color:#9A1219">verify this summary online</a>. Any change to the PDF makes it fail verification.</p>'
    . '<p style="color:#666;font-size:13px">Sent by BlackSheep Drive. You can change what the summary includes, or turn it off, in the app under Settings &gt; Trip summary.</p>';
  $ok = bs_mail($email, "Your trip summary: $title", bs_email_shell('Trip summary', $inner), "Your trip summary ($title, $date) is attached.\n",
    ['BlackSheep-Trip-' . date('Y-m-d-Hi') . '.pdf', $pdf]);
  if (!$ok) bs_json(['error' => 'We could not send the email.'], 500);
  bs_json(['ok' => true, 'code' => bs_trip_code_id($sig)] + (!empty($in['copy']) ? ['pdf' => base64_encode($pdf)] : []));
}

/** The public verify page's check: returns the signed payload, or null if it was changed. */
function bs_trip_check($d, $s) {
  $raw = @gzinflate(base64_decode(strtr((string)$d, '-_', '+/')), 200000); if ($raw === false || strlen((string)$s) !== 32) return null;
  if (!hash_equals(substr(bs_trip_sig($raw), 0, 32), (string)$s)) return null;
  $t = json_decode($raw, true); return is_array($t) ? $t + ['_sig' => bs_trip_sig($raw)] : null;
}
