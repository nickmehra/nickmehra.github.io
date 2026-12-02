<?php
// BlackSheep Nav: Trusted friends and Follow me (Dec 1 2026). Included from app-api.php after sign-in; not callable directly.
// A trusted friend is another BlackSheep account that approved once, the first time they were added. After that they can
// follow any trip the driver chooses to share: live position, a pin every 1 km, an alert every 10 km and at arrival, and
// the trip summary PDF. Alerts go through the BlackSheep app (no texts are sent by the server).
// Kept: each side's list of trusted friends (name the driver gave, the friend's account) and, for a trip being shared,
// its pins and last position. A trip's record is deleted 7 days after it ends.
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'follow.php') { http_response_code(404); exit; }

function fl_dir($s) { $d = bs_dir() . '/follow/' . $s; if (!is_dir($d)) @mkdir($d, 0750, true); return $d; }
function fl_trip_file($ownerId) { return fl_dir('trips') . '/' . preg_replace('~[^a-f0-9]~', '', $ownerId) . '.json'; }
function fl_first($a) { $f = trim((string)($a['first'] ?? '')); return $f !== '' ? mb_substr($f, 0, 30) : 'Your friend'; }
function fl_chat_file($x, $y) { $p = [$x, $y]; sort($p); return fl_dir('chats') . '/' . hash('sha256', implode('|', $p)) . '.json'; }
function fl_is_friend($a, $peer) { if ($peer === '') return false; foreach ($a['friends'] ?? [] as $f) if (($f['follower'] ?? '') === $peer && ($f['status'] ?? '') === 'ok') return true; return !empty($a['following'][$peer]); }
function fl_unread($me, $peer) { if ($peer === '') return 0; $c = bs_jread(fl_chat_file($me, $peer)); if (!$c) return 0; $seen = (int)($c['seen'][$me] ?? 0); $n = 0;
  foreach ($c['m'] ?? [] as $m) if ($m['f'] !== $me && $m['t'] > $seen) $n++; return $n; }
function fl_housekeeping() {
  foreach (glob(fl_dir('chats') . '/*.json') ?: [] as $f) if (filemtime($f) < time() - 30 * 86400) @unlink($f);
  foreach (glob(fl_dir('trips') . '/*.json') ?: [] as $f) if (filemtime($f) < time() - 7 * 86400) @unlink($f);
  foreach (glob(fl_dir('invites') . '/*.json') ?: [] as $f) if (filemtime($f) < time() - 14 * 86400) @unlink($f);
  foreach (glob(fl_dir('maps') . '/*.json') ?: [] as $f) if (filemtime($f) < time() - 7 * 86400) @unlink($f);
}

function bs_follow_api($act, $in, $a, $k) {
  $me = bs_acc_id($a['email']);
  if (mt_rand(1, 40) === 1) fl_housekeeping();

  if ($act === 'friends_list') {
    $out = [];
    foreach ($a['friends'] ?? [] as $fid => $f) $out[] = ['id' => $fid, 'name' => $f['name'] ?? '', 'status' => $f['status'] ?? 'pending', 'type' => $f['type'] ?? 'app', 'email' => $f['email'] ?? '', 'peer' => $f['follower'] ?? '', 'unread' => fl_unread($me, $f['follower'] ?? '')];
    $fol = [];
    foreach ($a['following'] ?? [] as $oid => $f) {
      $t = bs_jread(fl_trip_file($oid));
      $fol[] = ['owner' => $oid, 'name' => $f['name'] ?? '', 'live' => (bool)($t && !empty($t['active']) && in_array($me, $t['friends'] ?? [], true))];
    }
    bs_json(['ok' => true, 'friends' => $out, 'following' => $fol]);
  }

  if ($act === 'friend_invite') {
    if (!bs_rate_ok('friend-invite', 40, 3600)) bs_json(['error' => 'Too many invites right now. Please try again later.'], 429);
    if (count($a['friends'] ?? []) >= 25) bs_json(['error' => 'You can have up to 25 trusted friends.'], 422);
    $name = bs_clean($in['name'] ?? '', 40); if ($name === '') bs_json(['error' => 'Please give your friend a name.'], 422);
    $fid = bin2hex(random_bytes(6));
    $alpha = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; $code = ''; for ($i = 0; $i < 6; $i++) $code .= $alpha[random_int(0, strlen($alpha) - 1)];
    $a['friends'][$fid] = ['name' => $name, 'status' => 'pending', 'code' => $code, 't' => time()];
    bs_acc_save($a);
    bs_jwrite(fl_dir('invites') . "/$code.json", ['owner' => $me, 'fid' => $fid, 't' => time()]);
    bs_json(['ok' => true, 'id' => $fid, 'code' => $code, 'link' => "https://blacksheepdigitalworks.ca/friend/?c=$code", 'from' => fl_first($a)]);
  }

  // a PDF only friend (Dec 1 2026): no app, account or subscription; they only get the trip summary PDF by email at the end
  if ($act === 'friend_add_email') {
    if (count($a['friends'] ?? []) >= 25) bs_json(['error' => 'You can have up to 25 trusted friends.'], 422);
    $name = bs_clean($in['name'] ?? '', 40); $email = strtolower(trim((string)($in['email'] ?? '')));
    if ($name === '') bs_json(['error' => 'Please give your friend a name.'], 422);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) bs_json(['error' => 'Please enter a valid email address.'], 422);
    $fid = bin2hex(random_bytes(6));
    $a['friends'][$fid] = ['name' => $name, 'status' => 'ok', 'type' => 'email', 'email' => $email, 't' => time()];
    bs_acc_save($a); bs_json(['ok' => true, 'id' => $fid]);
  }

  if ($act === 'friend_peek' || $act === 'friend_accept') {
    $code = strtoupper(preg_replace('~[^A-Za-z0-9]~', '', (string)($in['code'] ?? '')));
    $inv = $code !== '' ? bs_jread(fl_dir('invites') . "/$code.json") : null;
    if (!$inv) bs_json(['error' => 'That invite has expired or was already used. Ask your friend to send a new one.'], 404);
    if ($inv['owner'] === $me) bs_json(['error' => 'That invite is your own. Send it to your friend.'], 422);
    $owner = bs_acc_load_id($inv['owner']); if (!$owner || empty($owner['friends'][$inv['fid']])) bs_json(['error' => 'That invite is no longer valid.'], 404);
    if ($act === 'friend_peek') bs_json(['ok' => true, 'from' => fl_first($owner)]);
    $owner['friends'][$inv['fid']] = array_merge($owner['friends'][$inv['fid']], ['status' => 'ok', 'follower' => $me, 'code' => '', 'approved' => time()]);
    bs_acc_save($owner);
    $a['following'][$inv['owner']] = ['name' => fl_first($owner), 't' => time()];
    // friends both ways (Dec 1 2026): the one who approves gets the inviter as a trusted friend too, so either can share
    // a trip, watch the other live when they choose to share, and message each other in the app
    $have = false; foreach ($a['friends'] ?? [] as $f0) if (($f0['follower'] ?? '') === $inv['owner']) $have = true;
    if (!$have) $a['friends'][bin2hex(random_bytes(6))] = ['name' => fl_first($owner), 'status' => 'ok', 'follower' => $inv['owner'], 't' => time()];
    $owner['following'][$me] = ['name' => fl_first($a), 't' => time()]; bs_acc_save($owner);
    bs_acc_save($a);
    @unlink(fl_dir('invites') . "/$code.json");
    bs_push($owner, 'Trusted friend approved', ($owner['friends'][$inv['fid']]['name'] ?? 'Your friend') . ' can now follow your trips when you share them.', ['type' => 'friend_ok']);
    bs_json(['ok' => true, 'from' => fl_first($owner)]);
  }

  if ($act === 'friend_remove') {
    $fid = (string)($in['id'] ?? ''); $f = $a['friends'][$fid] ?? null;
    if ($f) {
      // removing a friend removes the friendship both ways
      if (!empty($f['follower']) && ($fa = bs_acc_load_id($f['follower']))) {
        unset($fa['following'][$me]);
        foreach ($fa['friends'] ?? [] as $k2 => $f2) if (($f2['follower'] ?? '') === $me) unset($fa['friends'][$k2]);
        bs_acc_save($fa); unset($a['following'][$f['follower']]);
      }
      if (!empty($f['code'])) @unlink(fl_dir('invites') . '/' . $f['code'] . '.json');
      unset($a['friends'][$fid]); bs_acc_save($a);
    }
    bs_json(['ok' => true]);
  }

  if ($act === 'unfollow') {
    $oid = preg_replace('~[^a-f0-9]~', '', (string)($in['owner'] ?? ''));
    unset($a['following'][$oid]); bs_acc_save($a);
    if ($o = bs_acc_load_id($oid)) { foreach ($o['friends'] ?? [] as $fid => $f) if (($f['follower'] ?? '') === $me) unset($o['friends'][$fid]); bs_acc_save($o); }
    bs_json(['ok' => true]);
  }

  // ---- messages between trusted friends (Dec 1 2026): kept 30 days after the last message ----
  if ($act === 'chat_send' || $act === 'chat_list') {
    $peer = preg_replace('~[^a-f0-9]~', '', (string)($in['peer'] ?? ''));
    if (!fl_is_friend($a, $peer)) bs_json(['error' => 'You can only message your trusted friends.'], 403);
    $file = fl_chat_file($me, $peer); $c = bs_jread($file) ?: ['m' => [], 'seen' => []];
    if ($act === 'chat_send') {
      if (!bs_rate_ok('chat-' . $me, 120, 3600)) bs_json(['error' => 'Too many messages right now. Please slow down a little.'], 429);
      $txt = mb_substr(trim(strip_tags((string)($in['text'] ?? ''))), 0, 1000); if ($txt === '') bs_json(['error' => 'Type a message first.'], 422);
      $c['m'][] = ['f' => $me, 'x' => $txt, 't' => time()]; $c['m'] = array_slice($c['m'], -300);
      $c['seen'][$me] = time(); bs_jwrite($file, $c);
      if ($pa = bs_acc_load_id($peer)) bs_push($pa, 'Message from ' . fl_first($a), mb_substr($txt, 0, 120), ['type' => 'chat', 'peer' => $me]);
      bs_json(['ok' => true]);
    }
    $c['seen'][$me] = time(); bs_jwrite($file, $c);
    $since = (int)($in['since'] ?? 0);
    $out = []; foreach ($c['m'] as $m) if ($m['t'] > $since) $out[] = ['mine' => $m['f'] === $me, 'text' => $m['x'], 't' => $m['t']];
    bs_json(['ok' => true, 'messages' => $out]);
  }

  // ---- Follow me (the driver) ----
  if ($act === 'follow_start') {
    $ids = array_map('strval', (array)($in['friends'] ?? [])); $to = [];
    $mails = [];
    foreach ($ids as $fid) { $f = $a['friends'][$fid] ?? null; if (!$f || ($f['status'] ?? '') !== 'ok') continue;
      if (($f['type'] ?? 'app') === 'email') { if (!empty($f['email'])) $mails[] = $f['email']; } elseif (!empty($f['follower'])) $to[] = $f['follower']; }
    if (!$to && !$mails) bs_json(['error' => 'Pick at least one trusted friend who has approved.'], 422);
    $dest = bs_clean($in['dest'] ?? '', 80);
    $t = ['id' => bin2hex(random_bytes(6)), 'active' => true, 'start' => time(), 'dest' => $dest, 'friends' => array_values(array_unique($to)), 'pins' => [], 'live' => null, 'km' => 0, 'mails' => array_values(array_unique($mails))];
    bs_jwrite(fl_trip_file($me), $t);
    $who = fl_first($a);
    foreach ($t['friends'] as $fid) if ($fa = bs_acc_load_id($fid))
      bs_push($fa, "$who started a trip", ($dest !== '' ? "Heading to $dest. " : '') . 'Tap to watch live.', ['type' => 'follow', 'owner' => $me]);
    bs_json(['ok' => true, 'id' => $t['id'], 'friends' => count($t['friends']), 'emails' => count($t['mails'])]);
  }

  if ($act === 'follow_update') {
    $t = bs_jread(fl_trip_file($me)); if (!$t || empty($t['active'])) bs_json(['ok' => false, 'active' => false]);
    $f = fn($v) => round((float)$v, 6);
    $t['live'] = ['lat' => $f($in['lat'] ?? 0), 'lon' => $f($in['lon'] ?? 0), 'hd' => round((float)($in['heading'] ?? 0)), 'sp' => round((float)($in['speed'] ?? 0), 1),
      'eta' => (int)($in['eta'] ?? 0), 't' => time()];
    $push = null;
    if (!empty($in['pin']) && is_array($in['pin']) && count($t['pins']) < 2000) {
      $km = (int)($in['pin'][2] ?? 0);
      $t['pins'][] = [$f($in['pin'][0]), $f($in['pin'][1]), $km, time()];
      $t['km'] = max($t['km'], $km);
      if ($km > 0 && $km % 10 === 0) $push = $km;
    }
    bs_jwrite(fl_trip_file($me), $t);
    if ($push) { $who = fl_first($a);
      foreach ($t['friends'] as $fid) if ($fa = bs_acc_load_id($fid))
        bs_push($fa, "$who has driven $push km", count($t['pins']) . ' pins on the map so far. Tap to watch live.', ['type' => 'follow', 'owner' => $me]); }
    bs_json(['ok' => true, 'active' => true]);
  }

  if ($act === 'follow_end') {
    $t = bs_jread(fl_trip_file($me)); if (!$t) bs_json(['ok' => true]);
    $t['active'] = false; $t['ended'] = time(); $t['arrived'] = !empty($in['arrived']);
    // the route map page (every pin up to the checkered flag), linked from the PDF, the email and the friends' alerts
    $mid = substr(strtr(base64_encode(random_bytes(9)), '+/', 'xy'), 0, 12);
    bs_jwrite(fl_dir('maps') . "/$mid.json", ['owner' => $me, 'trip' => $t['id']]);
    $t['map'] = $mid; $mapUrl = bs_base() . "/trip-map.php?m=$mid";
    if (!empty($in['trip']) && is_array($in['trip'])) {
      require_once __DIR__ . '/trip-summary.php';
      // the PDF carries the same as friends see in the app: the pins along the route and a link to the full map
      $trip = $in['trip']; $trip['rows'] = array_slice((array)($trip['rows'] ?? []), 0, 26);
      $trip['rows'][] = ['Followed trip', count($t['pins']) . ' pins, one every kilometre'];
      $trip['rows'][] = ['Route map', $mapUrl];
      $stops = array_slice((array)($trip['stops'] ?? []), 0, 20);
      foreach ($t['pins'] as $pin) if ($pin[2] % 10 === 0 && count($stops) < 39)
        $stops[] = [date('g:i A', (int)$pin[3]), 'Pin at ' . $pin[2] . ' km', sprintf('%.5f, %.5f', $pin[0], $pin[1])];
      if (!empty($t['live']) && count($stops) < 40) $stops[] = [date('g:i A', (int)($t['live']['t'] ?? time())), $t['arrived'] ? 'Arrived' : 'Sharing ended', sprintf('%.5f, %.5f', $t['live']['lat'], $t['live']['lon'])];
      $trip['stops'] = $stops;
      $p = bs_trip_payload($trip); $json = json_encode($p, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); $sig = bs_trip_sig($json);
      $t['pdf'] = base64_encode(bs_trip_pdf($p, $sig, bs_trip_verify_url($json, $sig)));
    }
    bs_jwrite(fl_trip_file($me), $t);
    $who = fl_first($a);
    // PDF only friends: the trip summary by email, once, at the end
    if (!empty($t['pdf']) && !empty($t['mails']) && bs_rate_ok('follow-mail', 200, 3600)) {
      $pdf = base64_decode($t['pdf']);
      foreach (array_slice($t['mails'], 0, 10) as $em) {
        $inner = '<p>' . htmlspecialchars($who) . ' shared a trip summary with you from BlackSheep Nav' . ($t['dest'] ? ' (to ' . htmlspecialchars($t['dest']) . ')' : '') . '.</p>'
          . '<p>The summary is attached as a PDF. <a href="' . htmlspecialchars($mapUrl) . '" style="color:#9A1219">See the route with every pin</a> (available for 7 days).</p><p style="color:#666;font-size:13px">You received this because ' . htmlspecialchars($who)
          . ' added this email as a trusted friend for trip summaries. To stop, ask them to remove you.</p>';
        bs_mail($em, "Trip summary from $who", bs_email_shell('Trip summary', $inner), "$who shared a BlackSheep Nav trip summary with you. It's attached as a PDF.\n",
          ['BlackSheep-Trip-' . date('Y-m-d-Hi') . '.pdf', $pdf], $a['email']);
      }
    }
    foreach ($t['friends'] as $fid) if ($fa = bs_acc_load_id($fid))
      bs_push($fa, $t['arrived'] ? "$who arrived 🏁" : "$who finished sharing the trip", 'Tap to see the whole route' . (!empty($t['pdf']) ? ' and the trip summary PDF.' : '.'), ['type' => 'follow', 'owner' => $me]);
    bs_json(['ok' => true]);
  }

  // ---- watching (the trusted friend) ----
  if ($act === 'follow_watch' || $act === 'follow_pdf') {
    $oid = preg_replace('~[^a-f0-9]~', '', (string)($in['owner'] ?? ''));
    if (empty($a['following'][$oid])) bs_json(['error' => 'You are not set up to follow this person.'], 403);
    $t = bs_jread(fl_trip_file($oid));
    if (!$t || !in_array($me, $t['friends'] ?? [], true)) bs_json(['ok' => true, 'trip' => null, 'name' => $a['following'][$oid]['name'] ?? '']);
    if ($act === 'follow_pdf') bs_json(['ok' => true, 'pdf' => $t['pdf'] ?? '']);
    if (!empty($t['map'])) $t['map_url'] = bs_base() . '/trip-map.php?m=' . $t['map'];
    $has = !empty($t['pdf']); unset($t['pdf'], $t['friends']); $t['has_pdf'] = $has;
    bs_json(['ok' => true, 'trip' => $t, 'name' => $a['following'][$oid]['name'] ?? '']);
  }
}
