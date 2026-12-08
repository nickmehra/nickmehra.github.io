<?php
// API for the Viatrix app. Sign-in with the same email code as the website (no passwords).
//   GET  app-api.php?challenge                         -> "I'm human" puzzle (solved by the app)
//   POST {action:"send_code", email, pow}              -> emails a 6-digit code
//   POST {action:"trip_code", email, pow} / {action:"trip_verify", email, code} -> {token}
//   POST {action:"trip_send", email, token, trip:{title,date,rows,stops}, [copy]} -> emails a signed letterhead PDF (nothing stored)
//   POST {action:"trip_pdf", email, token, trip} -> the same signed PDF, returned (reprints from the app's last 14 days)
//   POST {action:"login", email, code, device, [first,last,phone,title,username,consent]}
//   POST {action:"google", id_token, device, [first,last,phone,title,username,consent]} -> {token} or {create:true,email,first,last}
//        -> {token}; creates the account in the same step when it doesn't exist yet
//   Bearer token:
//   GET  ?me                                           -> profile + upcoming bookings (start time, address, arrival)
//   POST {action:"push", fcm}                          -> register this phone for instant alerts
//   POST {action:"credit_ticket"}                     -> 5-minute signed note for the AI credit server
//   POST {action:"circle_submit", to, driver, unit, schedule, odometer, items:[{n,r,t}]} -> emails the circle check to the employer
//   POST {action:"signout"}                            -> forget this phone
//   GET  ?operator&ref=R                               -> client: live position of their BlackSheep representative (if shared)
//   BlackSheep representatives (owner + staff):
//   GET  ?admin                                        -> bookings for the next 14 days across clients
//   POST {action:"confirm", ref, start}                -> set the confirmed start time (unix seconds)
//   POST {action:"checkin", ref}                       -> "A BlackSheep Media Operator has arrived": push + email
//   POST {action:"checkout", ref, [note]}              -> "visit finished": push + email (with the operator's note, if any); live position deleted
//   POST {action:"enroute", ref, [eta]}                -> representative started navigating: "on the way" alert to the client
//   POST {action:"location", ref, lat, lon, heading, speed, [eta]} -> live position for that one booking (only while shared);
//        the client sees it only from ~15 minutes before arrival (eta <= 900 s, or once it's within 15 min by time)
//   Owner only:
//   GET  ?staff | POST {action:"staff_add"|"staff_remove", email} -> manage BlackSheep representatives
require __DIR__ . '/bs-accounts.php';
header('Cache-Control: no-store');
// BlackSheep Studio calls this from its own page (phone, PC, web). Sign-in uses a Bearer token, never cookies,
// so any origin may call it (Dec 6 2026).
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }
bs_acc_housekeeping();

function app_booking_out($b) {
  $start = bs_booking_start($b);
  return ['ref' => $b['ref'], 'type' => $b['type'] ?? '', 'segment' => $b['segment'] ?? '', 'address' => $b['address'] ?? '',
    'date' => $b['date'] ?? '', 'slot' => $b['slot'] ?? '', 'start' => $start, 'confirmed' => !empty($b['confirmed_at']),
    'status' => $b['status'] ?? 'requested', 'arrived_at' => $b['arrived_at'] ?? 0, 'left_at' => $b['left_at'] ?? 0,
    'operator' => $b['op_name'] ?? ''];
}
function app_upcoming($a) {
  $out = [];
  foreach ($a['bookings'] ?? [] as $b) { $o = app_booking_out($b); if ($o['start'] > time() - 6 * 3600) $out[] = $o; }
  usort($out, function ($x, $y) { return $x['start'] <=> $y['start']; }); return $out;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  if (isset($_GET['challenge'])) bs_json(bs_pow_new());
  [$a, $k] = bs_dev_auth(); if (!$a) bs_json(['error' => 'Please sign in again.'], 401);
  if (isset($_GET['me'])) bs_json(['account' => bs_acc_public($a), 'upcoming' => app_upcoming($a), 'owner' => bs_is_owner($a),
      'role' => bs_is_owner($a) ? 'owner' : (bs_is_staff($a) ? 'staff' : 'client')]
    + (bs_is_owner($a) ? ['backup_key' => bs_backup_key(), 'push_ready' => bs_fcm_token() !== null] : []));
  if (isset($_GET['operator'])) {
    // a client may only see the representative for their OWN booking, while the visit is active, and only a fresh position
    $ref = bs_clean($_GET['ref'] ?? '', 40); $b = $a['bookings'][$ref] ?? null;
    if (!$b) bs_json(['error' => 'Booking not found'], 404);
    $l = $b['op_loc'] ?? null;
    if (!$l || !empty($b['left_at']) || $l['at'] < time() - 600) bs_json(['shared' => false]);
    // live view only from about 15 minutes before arrival (or once on site)
    $near = !empty($b['arrived_at']) || (isset($l['eta']) && $l['eta'] <= 900);
    if (!$near) bs_json(['shared' => false, 'enroute' => !empty($b['enroute_at'])]);
    bs_json(['shared' => true, 'lat' => $l['lat'], 'lon' => $l['lon'], 'at' => $l['at'], 'name' => $b['op_name'] ?? '']);
  }
  if (isset($_GET['staff'])) {
    if (!bs_is_owner($a)) bs_json(['error' => 'Not allowed'], 403);
    bs_json(['staff' => bs_staff()]);
  }
  if (isset($_GET['admin'])) {
    if (!bs_is_staff($a)) bs_json(['error' => 'Not allowed'], 403);
    $out = [];
    foreach (bs_bidx() as $ref => $id) {
      $c = bs_acc_load_id($id); $b = $c['bookings'][$ref] ?? null; if (!$b) continue;
      $o = app_booking_out($b);
      if ($o['start'] < time() - 12 * 3600 || $o['start'] > time() + 14 * 86400) continue;
      $o['client'] = $c['first'] . ' ' . $c['last']; $o['phone'] = $c['phone']; $o['title'] = $c['title']; $out[] = $o;
    }
    usort($out, function ($x, $y) { return $x['start'] <=> $y['start']; }); bs_json(['bookings' => $out]);
  }
  bs_json(['error' => 'Not found'], 404);
}

$in = bs_input(); $act = $in['action'] ?? '';
// trip summaries (no account needed): verify the email once, then email a letterhead PDF of a finished trip
if (in_array($act, ['trip_code', 'trip_verify', 'trip_send', 'trip_pdf'], true)) { require_once __DIR__ . '/trip-summary.php'; bs_trip_api($act, $in); }
// reports about a funny line in the app (Dec 1 2026): confirm the email once with a report code, then email the owner
if (in_array($act, ['report_code', 'report_verify', 'line_report'], true)) { require_once __DIR__ . '/line-report.php'; bs_report_api($act, $in); }
// the app's contact form (compliments, complaints, questions): emailed to the owner with the sender as Reply-To
if (in_array($act, ['contact_code', 'contact_verify', 'contact_send'], true)) { require_once __DIR__ . '/line-report.php'; bs_contact_api($act, $in); }
if ($act === 'send_code' || $act === 'login') {
  $email = strtolower(bs_clean($in['email'] ?? '', 120));
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) bs_json(['error' => 'Please enter a valid email address.'], 422);
  if ($act === 'send_code') {
    if (!bs_pow_ok($in['pow'] ?? null)) bs_json(['error' => 'Please try again.'], 422);
    if (!bs_rate_ok('codes', 60, 3600)) bs_json(['error' => 'Too many codes requested right now.'], 429);
    if (is_file(bs_code_file($email)) && filemtime(bs_code_file($email)) > time() - 45) bs_json(['error' => 'A code was just sent. Please wait a minute.'], 429);
    if (!bs_code_send($email, ($in['app'] ?? '') === 'studio' ? 'studio' : 'nav')) bs_json(['error' => 'We could not send the code.'], 500);
    bs_json(['ok' => true, 'exists' => bs_acc_load($email) !== null]);
  }
  $a = bs_acc_load($email);
  if (!$a) { // validate sign-up fields BEFORE spending the one-time code
    if (empty($in['consent'])) bs_json(['error' => 'Please accept the privacy notice to create your account.', 'create' => true], 422);
    [$err, $f] = bs_acc_fields($in);
    if ($err) bs_json(['error' => 'Please check your ' . implode(', ', $err) . '.', 'create' => true], 422);
    if (!bs_username_free($f['username'])) bs_json(['error' => 'That username is taken.', 'create' => true], 409);
  }
  $r = bs_code_check($email, $in['code'] ?? '');
  if ($r !== 'ok') bs_json(['error' => ['wrong' => 'That code doesn\'t match.', 'expired' => 'That code has expired.', 'locked' => 'Too many tries. Request a new code.'][$r]], 422);
  if (!$a) $a = bs_acc_create($email, $f, !empty($in['marketing']));
  $tok = bs_dev_issue($a, bs_clean($in['device'] ?? 'Phone', 40)); bs_acc_save($a);
  bs_json(['ok' => true, 'token' => $tok, 'owner' => bs_is_owner($a)]);
}

// ---- Sign in with Google (Dec 5 2026): the app sends the Google ID token it got from the phone's own Google account
// picker. Google confirms the token here (audience = the Viatrix web client, issuer, expiry, verified email); the
// account is then found or created exactly like an emailed code sign in. Nothing from Google is stored except the
// email, name and the details the user types in. ----
/** Google ID token (RS256 JWT) checked against Google's public certificates. Returns the claims, or null if it can't be
 *  confirmed this way (bad signature, unknown key, or the certificates couldn't be fetched). */
function bs_google_certs($force = false) {
  $f = bs_dir() . '/google-certs.json';
  $c = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
  if (!$force && is_array($c) && ($c['until'] ?? 0) > time() && !empty($c['keys'])) return $c['keys'];
  $ctx = stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]);
  $raw = @file_get_contents('https://www.googleapis.com/oauth2/v1/certs', false, $ctx);
  $keys = $raw ? json_decode($raw, true) : null;
  if (!is_array($keys) || !$keys) return is_array($c) ? ($c['keys'] ?? []) : [];
  $age = 3600;
  foreach (($http_response_header ?? []) as $h) if (preg_match('~max-age=(\d+)~i', $h, $m)) $age = max(300, min(86400, (int)$m[1]));
  @file_put_contents($f, json_encode(['until' => time() + $age, 'keys' => $keys]));
  return $keys;
}
function bs_gjwt_b64($s) { return base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4)); }
function bs_google_verify($jwt) {
  $p = explode('.', $jwt); if (count($p) !== 3) return null;
  $h = json_decode((string)bs_gjwt_b64($p[0]), true); $c = json_decode((string)bs_gjwt_b64($p[1]), true); $sig = bs_gjwt_b64($p[2]);
  if (!is_array($h) || !is_array($c) || ($h['alg'] ?? '') !== 'RS256' || empty($h['kid']) || $sig === false) return null;
  $keys = bs_google_certs();
  if (!isset($keys[$h['kid']])) $keys = bs_google_certs(true);
  if (!isset($keys[$h['kid']])) return null;
  $pub = @openssl_pkey_get_public($keys[$h['kid']]); if (!$pub) return null;
  return openssl_verify($p[0] . '.' . $p[1], $sig, $pub, OPENSSL_ALGO_SHA256) === 1 ? $c : null;
}
const BS_GOOGLE_CLIENT_IDS = ['999809960768-ec6ls16pofku5q425g9kelcndiaus991.apps.googleusercontent.com'];
if ($act === 'google') {
  if (!bs_rate_ok('google', 200, 3600)) bs_json(['error' => 'Too many sign ins right now. Please try again in a few minutes.'], 429);
  $idt = (string)($in['id_token'] ?? '');
  if ($idt === '' || strlen($idt) > 4096 || !preg_match('~^[A-Za-z0-9_\-]+\.[A-Za-z0-9_\-]+\.[A-Za-z0-9_\-]+$~', $idt)) bs_json(['error' => 'Google sign in did not finish. Please try again.'], 422);
  // checked right here with Google's published signing keys (Google's recommended way for production, free and with no
  // usage limit); the keys are cached until Google says they change. Google's tokeninfo check is only a fallback.
  $g = bs_google_verify($idt);
  if ($g === null) {
    $raw = @file_get_contents('https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($idt), false,
      stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]));
    $g = $raw ? json_decode($raw, true) : null;
  }
  $verified = isset($g['email_verified']) && ($g['email_verified'] === true || $g['email_verified'] === 'true');
  if (!is_array($g) || !in_array($g['aud'] ?? '', BS_GOOGLE_CLIENT_IDS, true)
      || !in_array($g['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)
      || (int)($g['exp'] ?? 0) < time() - 60 || !$verified)
    bs_json(['error' => 'Google could not confirm this account. Please try again.'], 401);
  $email = strtolower(bs_clean($g['email'] ?? '', 120));
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) bs_json(['error' => 'Google did not share an email for this account.'], 422);
  $a = bs_acc_load($email);
  if (!$a) {
    // first time: the app shows the sign up details (name filled in from Google) and sends them back with the same token
    if (empty($in['consent'])) bs_json(['ok' => true, 'create' => true, 'email' => $email,
      'first' => bs_clean($g['given_name'] ?? '', 60), 'last' => bs_clean($g['family_name'] ?? '', 60)]);
    [$err, $f] = bs_acc_fields($in);
    if ($err) bs_json(['error' => 'Please check your ' . implode(', ', $err) . '.', 'create' => true], 422);
    if (!bs_username_free($f['username'])) bs_json(['error' => 'That username is taken.', 'create' => true], 409);
    $a = bs_acc_create($email, $f, !empty($in['marketing']));
  }
  $tok = bs_dev_issue($a, bs_clean($in['device'] ?? 'Phone', 40)); bs_acc_save($a);
  bs_json(['ok' => true, 'token' => $tok, 'owner' => bs_is_owner($a)]);
}

[$a, $k] = bs_dev_auth(); if (!$a) bs_json(['error' => 'Please sign in again.'], 401);
// ---- AI credits (Dec 6 2026): a 5-minute signed note saying "this BlackSheep account is signed in", for the credit
// server (Cloudflare) that keeps AI credits. Signed with this site's key (public half at /booking-key.php). ----
if ($act === 'credit_ticket') {
  require_once __DIR__ . '/bs-cloud.php';
  $body = json_encode(['aud' => 'bs-credits', 'sub' => bs_b64e(bs_acc_id($a['email'])), 'email' => $a['email'], 'exp' => time() + 300], JSON_UNESCAPED_SLASHES);
  if (!openssl_sign($body, $der, bs_cf_key(), OPENSSL_ALGO_SHA256)) bs_json(['error' => 'Please try again.'], 500);
  bs_json(['ok' => true, 'ticket' => bs_b64e($body) . '.' . bs_b64e($der)]);
}
// ---- Viatrix profile and settings backup (Dec 1 2026): username, display picture and the app's settings,
// kept with the account so a reinstall comes back exactly as the user had it ----
if ($act === 'nav_get') bs_json(['ok' => true, 'nav' => $a['nav'] ?? (object)[]]);
// the trial ended without upgrading: the Viatrix profile is deleted (the shared booking account itself stays)
if ($act === 'nav_clear') { unset($a['nav']); bs_acc_save($a); bs_json(['ok' => true]); }
// Viatrix messenger (Dec 8 2026): end to end encrypted chats, groups, attachments
if (strpos($act, 'm_') === 0) { require_once __DIR__ . '/follow.php'; require_once __DIR__ . '/messenger.php'; bs_messenger_api($act, $in, $a); }
// Trusted friends and Follow me (Dec 1 2026)
if (in_array($act, ['friends_list', 'friend_invite', 'friend_add_email', 'chat_send', 'chat_list', 'friend_peek', 'friend_accept', 'friend_remove', 'unfollow', 'follow_start', 'follow_update', 'follow_end', 'follow_watch', 'follow_pdf'], true)) {
  require_once __DIR__ . '/follow.php'; bs_follow_api($act, $in, $a, $k);
}
// ---- Viatrix circle check (Dec 8 2026, Nick chose automatic email): the driver's signed daily trip inspection is emailed
// to the employer they entered, naming the driver and unit, with every defect and note. Nothing is stored except a
// per account daily counter (20 a day) to stop misuse; replies go to the driver's account email. ----
if ($act === 'circle_submit') {
  $to = trim((string)($in['to'] ?? ''));
  if (!filter_var($to, FILTER_VALIDATE_EMAIL)) bs_json(['error' => "That employer email doesn't look right."], 400);
  $d = bs_dir() . '/cc_limits'; if (!is_dir($d)) @mkdir($d, 0750, true);
  foreach (glob("$d/*.json") ?: [] as $f) if (filemtime($f) < time() - 2 * 86400) @unlink($f);
  $lf = $d . '/' . hash('sha256', 'cc|' . strtolower($a['email'] ?? '') . '|' . date('Y-m-d')) . '.json';
  $n = is_file($lf) ? (int)file_get_contents($lf) : 0; if ($n >= 20) bs_json(['error' => 'Daily limit reached. Email it yourself from the app.'], 429);
  file_put_contents($lf, (string)($n + 1));
  $cl = function ($v, $m) { return mb_substr(trim(strip_tags((string)$v)), 0, $m); };
  $driver = $cl($in['driver'] ?? '', 80) ?: 'Driver not named'; $unit = $cl($in['unit'] ?? '', 80) ?: 'Unit not entered';
  $sched = $cl($in['schedule'] ?? '', 120); $odo = $cl($in['odometer'] ?? '', 40);
  $items = is_array($in['items'] ?? null) ? array_slice($in['items'], 0, 80) : [];
  $rows = ''; $txt = ''; $maj = 0; $min = 0;
  foreach ($items as $it) {
    $nm = $cl($it['n'] ?? '', 80); $r = strtoupper($cl($it['r'] ?? '', 8)); $nt = $cl($it['t'] ?? '', 400);
    if ($r === 'MAJOR') $maj++; if ($r === 'MINOR') $min++;
    $lab = ['GOOD' => 'Good', 'MINOR' => 'Minor defect', 'MAJOR' => 'MAJOR DEFECT'][$r] ?? 'Not checked';
    $col = $r === 'MAJOR' ? '#b02a2a' : ($r === 'MINOR' ? '#9a6b00' : '#2b6b45');
    $rows .= '<tr><td style="padding:4px 10px 4px 0">' . htmlspecialchars($nm) . '</td><td style="color:' . $col . ';font-weight:bold">' . $lab . '</td><td>' . htmlspecialchars($nt) . '</td></tr>';
    $txt .= "$nm: $lab" . ($nt !== '' ? ". $nt" : '') . "\n";
  }
  $when = date('M j, Y g:i A');
  $html = '<p><b>' . htmlspecialchars($driver) . '</b> submitted a circle check (daily trip inspection) for <b>' . htmlspecialchars($unit) . '</b> on ' . $when . '.</p>'
    . '<p>' . htmlspecialchars($sched) . ($odo !== '' ? '. Odometer ' . htmlspecialchars($odo) : '') . '</p>'
    . '<p><b>' . $maj . ' major, ' . $min . ' minor</b>' . ($maj > 0 ? ' <span style="color:#b02a2a">(a major defect: the vehicle should not be driven until it is fixed)</span>' : '') . '</p>'
    . '<table style="border-collapse:collapse;font-size:14px">' . $rows . '</table>'
    . '<p style="color:#777;font-size:12px">Sent by the Viatrix app for the driver. Reply to reach the driver. Viatrix keeps no copy of this report.</p>';
  $sub = "Circle check: $driver, $unit" . ($maj > 0 ? " ($maj MAJOR)" : ($min > 0 ? " ($min minor)" : ', no defects'));
  $ok = bs_mail($to, $sub, bs_email_shell('Circle check', $html), "$driver, $unit, $when\n$sched\n$maj major, $min minor\n\n$txt", null, $a['email'] ?? BS_OWNER_EMAIL, 'viatrix');
  if (!$ok) bs_json(['error' => "The email couldn't be sent right now."], 502);
  bs_json(['ok' => true]);
}
if ($act === 'nav_set') {
  $n = $a['nav'] ?? [];
  if (isset($in['username'])) $n['username'] = mb_substr(trim(strip_tags((string)$in['username'])), 0, 40);
  if (isset($in['avatar'])) $n['avatar'] = preg_replace('/[^a-z0-9_]/', '', (string)$in['avatar']);
  if (isset($in['photo'])) { $ph = (string)$in['photo']; if (strlen($ph) > 280000) bs_json(['error' => 'That picture is too large.'], 413); $n['photo'] = $ph; }
  if (isset($in['settings'])) { $st = (string)$in['settings']; if (strlen($st) > 120000) bs_json(['error' => 'Settings are too large to back up.'], 413); $n['settings'] = $st; }
  $n['updated'] = time(); $a['nav'] = $n; bs_acc_save($a); bs_json(['ok' => true]);
}
// ---- trial (Dec 1 2026): one 7 day trial per email every 90 days. Only the email's hash and the trial start are kept,
// and that record is deleted once it is 90 days old ----
if ($act === 'trial_status' || $act === 'trial_start') {
  $d = bs_dir() . '/trials'; if (!is_dir($d)) @mkdir($d, 0750, true);
  foreach (glob("$d/*.json") ?: [] as $f) if (filemtime($f) < time() - 90 * 86400) @unlink($f);
  $file = $d . '/' . hash('sha256', 't|' . strtolower($a['email'] ?? '')) . '.json';
  $t = is_file($file) ? json_decode(file_get_contents($file), true) : null;
  if ($act === 'trial_start' && !$t) { $t = ['start' => time()]; bs_jwrite($file, $t); }
  $start = $t['start'] ?? 0;
  bs_json(['ok' => true, 'start' => $start, 'ends' => $start ? $start + 7 * 86400 : 0, 'eligible' => !$t, 'next' => $start ? $start + 90 * 86400 : 0]);
}
if ($act === 'push') { $a['devices'][$k]['fcm'] = bs_clean($in['fcm'] ?? '', 300); bs_acc_save($a); bs_json(['ok' => true]); }
if ($act === 'signout') { array_splice($a['devices'], $k, 1); bs_acc_save($a); bs_json(['ok' => true]); }
if ($act === 'staff_add' || $act === 'staff_remove') {
  if (!bs_is_owner($a)) bs_json(['error' => 'Not allowed'], 403);
  $e = strtolower(bs_clean($in['email'] ?? '', 120));
  if (!filter_var($e, FILTER_VALIDATE_EMAIL)) bs_json(['error' => 'Please enter a valid email address.'], 422);
  $list = bs_staff();
  $list = $act === 'staff_add' ? array_merge($list, [$e]) : array_values(array_filter($list, function ($x) use ($e) { return $x !== $e; }));
  bs_staff_save($list); bs_json(['ok' => true, 'staff' => bs_staff()]);
}
if ($act === 'confirm' || $act === 'checkin' || $act === 'checkout' || $act === 'location' || $act === 'enroute') {
  if (!bs_is_staff($a)) bs_json(['error' => 'Not allowed'], 403);
  $ref = bs_clean($in['ref'] ?? '', 40); $id = bs_bidx()[$ref] ?? null; $c = $id ? bs_acc_load_id($id) : null;
  if (!$c || empty($c['bookings'][$ref])) bs_json(['error' => 'Booking not found'], 404);
  if ($act === 'confirm') {
    $c['bookings'][$ref]['confirmed_at'] = (int)($in['start'] ?? 0); $c['bookings'][$ref]['status'] = 'confirmed';
    bs_acc_save($c); bs_json(['ok' => true]);
  }
  $addr = $c['bookings'][$ref]['address'] ?? 'your property';
  // the client sees only the attending representative's FIRST name, taken from the account they are signed in with
  if ($act !== 'confirm') { $fn = bs_clean(explode(' ', trim($a['first'] ?? ''))[0], 40); if ($fn !== '') $c['bookings'][$ref]['op_name'] = $fn; }
  $nm = $c['bookings'][$ref]['op_name'] ?? '';
  $who = 'Your BlackSheep Media Operator' . ($nm !== '' ? ", $nm," : '');
  $whoL = lcfirst($who);
  $whoS = 'Your BlackSheep Media Operator' . ($nm !== '' ? " ($nm)" : '');
  if ($act === 'enroute') {
    if (!empty($c['bookings'][$ref]['enroute_at']) && $c['bookings'][$ref]['enroute_at'] > time() - 6 * 3600) bs_json(['ok' => true, 'pushed' => 0]);
    $c['bookings'][$ref]['enroute_at'] = time(); bs_acc_save($c);
    $eta = isset($in['eta']) ? max(1, (int)round($in['eta'] / 60)) : 0;
    $at = '';
    if ($eta) { $d = new DateTime('@' . (time() + $eta * 60)); $d->setTimezone(new DateTimeZone('America/Toronto')); $at = $d->format('g:i A'); }
    $msg = $who . ' is on the way to ' . $addr . '.' . ($eta ? " Estimated arrival: about $eta min (around $at)." : '')
      . ' You can follow them live on the map in Viatrix about 15 minutes before they arrive.';
    $sent = bs_push($c, 'On the way', $msg, ['type' => 'enroute', 'ref' => $ref, 'operator' => $nm]);
    bs_mail($c['email'], 'Your BlackSheep Media Operator is on the way', bs_email_shell('On the way', '<p>Hi ' . htmlspecialchars($c['first']) . ', ' . htmlspecialchars($msg) . '</p>'), "Hi {$c['first']}, $msg\n");
    bs_json(['ok' => true, 'pushed' => $sent]);
  }
  if ($act === 'location') {
    if (!empty($c['bookings'][$ref]['left_at'])) bs_json(['ok' => false, 'error' => 'This visit is finished.'], 409);
    $lat = (float)($in['lat'] ?? 0); $lon = (float)($in['lon'] ?? 0);
    if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180 || ($lat == 0 && $lon == 0)) bs_json(['error' => 'Bad position'], 422);
    $eta = isset($in['eta']) ? (int)$in['eta'] : null;
    $prev = $c['bookings'][$ref]['op_loc'] ?? null;
    $c['bookings'][$ref]['op_loc'] = ['lat' => round($lat, 5), 'lon' => round($lon, 5), 'at' => time()] + ($eta !== null ? ['eta' => $eta] : []);
    bs_acc_save($c);
    // the moment the live view opens (about 15 minutes out), the client gets one alert
    $wasNear = $prev && isset($prev['eta']) && $prev['eta'] <= 900;
    if ($eta !== null && $eta <= 900 && !$wasNear && empty($c['bookings'][$ref]['arrived_at']))
      bs_push($c, 'About 15 minutes away', $who . ' is about 15 minutes away. Their live location is now visible on your map in Viatrix.', ['type' => 'near', 'ref' => $ref, 'operator' => $nm]);
    bs_json(['ok' => true]);
  }
  if ($act === 'checkout') {
    // optional note from the operator about the visit (Day route "clear stop" message), plain text, max 1000 chars
    $note = isset($in['note']) ? trim(mb_substr(strip_tags((string)$in['note']), 0, 1000)) : '';
    $c['bookings'][$ref]['left_at'] = time(); unset($c['bookings'][$ref]['op_loc']);   // live position deleted at check-out
    if ($note !== '') $c['bookings'][$ref]['left_note'] = $note;
    bs_acc_save($c);
    $pushText = "$who has finished and left $addr." . ($note !== '' ? ' Note: ' . mb_substr($note, 0, 140) . (mb_strlen($note) > 140 ? '…' : '') : '');
    $sent = bs_push($c, 'Visit finished', $pushText, ['type' => 'left', 'ref' => $ref, 'operator' => $nm]);
    $noteHtml = $note !== '' ? '<p><b>Note from the visit:</b><br>' . nl2br(htmlspecialchars($note)) . '</p>' : '';
    bs_mail($c['email'], 'Visit finished', bs_email_shell('Visit finished', '<p>Hi ' . htmlspecialchars($c['first']) . ', ' . htmlspecialchars($whoL) . ' has finished and left <b>' . htmlspecialchars($addr) . '</b> (booking ' . htmlspecialchars($ref) . '). Thank you!</p>' . $noteHtml),
      "Hi {$c['first']}, $whoL has finished and left $addr (booking $ref). Thank you!\n" . ($note !== '' ? "\nNote from the visit:\n$note\n" : ''));
    bs_json(['ok' => true, 'pushed' => $sent]);
  }
  $c['bookings'][$ref]['arrived_at'] = time(); bs_acc_save($c);
  $sent = bs_push($c, "$who has arrived", "$who is on site at $addr.", ['type' => 'arrived', 'ref' => $ref, 'operator' => $nm]);
  bs_mail($c['email'], $whoS . ' has arrived', bs_email_shell('Your BlackSheep Media Operator has arrived', '<p>Hi ' . htmlspecialchars($c['first']) . ', ' . htmlspecialchars(lcfirst($who)) . ' has arrived at <b>' . htmlspecialchars($addr) . '</b> for your booking ' . htmlspecialchars($ref) . '.</p>'),
    "Hi {$c['first']}, $whoL has arrived at $addr for your booking $ref.\n");
  bs_json(['ok' => true, 'pushed' => $sent]);
}
bs_json(['error' => 'Unknown action'], 400);
