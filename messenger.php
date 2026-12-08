<?php
// Viatrix messenger (Dec 8 2026). Included from app-api.php after sign-in; not callable directly.
// End to end encrypted: the server only ever holds sealed message text ("ct"), sealed attachment blobs and, per member,
// the chat key sealed to that member's public key. It cannot read messages, pictures, files or voice notes.
// Kept until deleted: chats stay until every member has deleted them or a sender deletes a message for everyone
// (then its sealed text is wiped here too). Disappearing chats drop events older than the chat's timer.
// Kept per user (encrypted at rest with the site key): a random messenger id, a PIN, the public key, the passphrase
// sealed key backup (unreadable without the user's passphrase), contacts and requests, chat settings, status lines,
// and whether the user lets others find them by username (off unless they turn it on).
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'messenger.php') { http_response_code(404); exit; }

const M_EDIT_WINDOW = 900;          // 15 minutes to edit a sent message
const M_DEL_WINDOW = 172800;        // 48 hours to delete a message for everyone
const M_BLOB_MAX = 67108864;        // 64 MB per attachment (sealed)
const M_CHUNK_MAX = 786432;         // base64 characters per upload part
const M_GROUP_MAX = 64;

function m_dir($s) { $d = bs_dir() . '/msgr/' . $s; if (!is_dir($d)) @mkdir($d, 0750, true); return $d; }
function m_uid_of($accId) { return substr(hash_hmac('sha256', $accId, bs_secret() . '|msgr'), 0, 24); }
function m_safe($s, $n = 64) { return substr(preg_replace('~[^a-zA-Z0-9_-]~', '', (string)$s), 0, $n); }
function m_ufile($uid) { return m_dir('u') . '/' . m_safe($uid) . '.bin'; }
function m_uload($uid) { $f = m_ufile($uid); return is_file($f) ? bs_dec(file_get_contents($f)) : null; }
function m_usave($u) { $f = m_ufile($u['uid']); $t = $f . '.tmp' . bin2hex(random_bytes(3)); file_put_contents($t, bs_enc($u)); @chmod($t, 0600); rename($t, $f); }
function m_cfile($cid) { return m_dir('c') . '/' . m_safe($cid) . '.bin'; }
function m_cload($cid) { $f = m_cfile($cid); return is_file($f) ? bs_dec(file_get_contents($f)) : null; }
function m_csave($c) { $f = m_cfile($c['cid']); $t = $f . '.tmp' . bin2hex(random_bytes(3)); file_put_contents($t, bs_enc($c)); @chmod($t, 0600); rename($t, $f); }
function m_efile($cid) { return m_dir('e') . '/' . m_safe($cid) . '.jsonl'; }
function m_find_load() { $f = m_dir('x') . '/find.bin'; return is_file($f) ? (bs_dec(file_get_contents($f)) ?: []) : []; }
function m_find_save($i) { $f = m_dir('x') . '/find.bin'; file_put_contents($f, bs_enc($i)); @chmod($f, 0600); }
function m_lock($name) { $h = fopen(m_dir('lock') . '/' . m_safe($name) . '.lock', 'c'); flock($h, LOCK_EX); return $h; }
function m_unlock($h) { flock($h, LOCK_UN); fclose($h); }

/** the account's messenger profile, created on first use (random id, unique 8 character PIN) */
function m_me($a) {
  $uid = m_uid_of(bs_acc_id($a['email'])); $u = m_uload($uid);
  if (!$u) {
    do { $pin = strtoupper(bin2hex(random_bytes(4))); } while (is_file(m_dir('pin') . "/$pin"));
    file_put_contents(m_dir('pin') . "/$pin", $uid);
    $u = ['uid' => $uid, 'acc' => bs_acc_id($a['email']), 'pin' => $pin, 'pub' => '', 'kb' => '', 'find' => false,
      'status' => ['def' => ['mode' => 'auto', 'text' => '', 'auto' => ''], 'per' => []], 'contacts' => [], 'convs' => [], 't' => time()];
  }
  $u['name'] = fl_first($a); $u['username'] = mb_substr((string)($a['nav']['username'] ?? ''), 0, 40);
  $u['ph'] = !empty($a['nav']['photo']) ? substr(md5($a['nav']['photo']), 0, 10) : '';
  $u['av'] = preg_replace('/[^a-z0-9_]/', '', (string)($a['nav']['avatar'] ?? ''));   // the display picture carries over from the account
  return $u;
}
/** what a viewer sees of someone's status: their setting for that chat if they made one, otherwise their default */
function m_status_for($u, $cid) {
  $s = $u['status']['per'][$cid] ?? ($u['status']['def'] ?? ['mode' => 'auto']);
  if (($s['mode'] ?? 'auto') === 'off') return '';
  if (($s['mode'] ?? 'auto') === 'manual') return mb_substr((string)($s['text'] ?? ''), 0, 80);
  $auto = $u['status']['def']['auto'] ?? ''; $at = (int)($u['status']['def']['auto_t'] ?? 0);
  return ($auto !== '' && $at > time() - 900) ? mb_substr($auto, 0, 80) : '';
}
function m_card($u, $cid = '') { return ['uid' => $u['uid'], 'name' => $u['name'] ?? '', 'username' => $u['username'] ?? '', 'pub' => $u['pub'] ?? '', 'ph' => $u['ph'] ?? '', 'av' => $u['av'] ?? '', 'status' => m_status_for($u, $cid)]; }
function m_direct_cid($x, $y) { $p = [$x, $y]; sort($p); return 'd' . substr(hash('sha256', implode('|', $p)), 0, 30); }
function m_is_contact($u, $other) { return ($u['contacts'][$other]['s'] ?? '') === 'ok'; }
function m_blocked($u, $other) { return ($u['contacts'][$other]['s'] ?? '') === 'blocked'; }
/** data only push: the phone decrypts and words the alert itself, so no message text passes through Google */
function m_push($uid, $data) {
  $u = m_uload($uid); if (!$u) return; $acc = bs_acc_load_id($u['acc']); if (!$acc) return;
  $t = bs_fcm_token(); if (!$t) return; [$tok, $proj] = $t;
  foreach ($acc['devices'] ?? [] as $d) {
    if (empty($d['fcm'])) continue;
    $msg = ['message' => ['token' => $d['fcm'], 'data' => array_map('strval', $data + ['type' => 'm']), 'android' => ['priority' => 'HIGH']]];
    bs_http_post("https://fcm.googleapis.com/v1/projects/$proj/messages:send", json_encode($msg), 'application/json', $tok);
  }
}
function m_events($cid, $since = 0, $max = 500) {
  $f = m_efile($cid); if (!is_file($f)) return [];
  $out = []; foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $l) { $e = json_decode($l, true); if ($e && $e['s'] > $since) $out[] = $e; }
  return count($out) > $max ? array_slice($out, 0, $max) : $out;
}
function m_rewrite($cid, $fn) {
  $f = m_efile($cid); if (!is_file($f)) return; $lines = [];
  foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $l) { $e = json_decode($l, true); if (!$e) continue; $e = $fn($e); if ($e !== null) $lines[] = json_encode($e, JSON_UNESCAPED_SLASHES); }
  $t = $f . '.tmp' . bin2hex(random_bytes(3)); file_put_contents($t, $lines ? implode("\n", $lines) . "\n" : ''); rename($t, $f);
}
function m_housekeeping() {
  $flag = m_dir('x') . '/hk.txt'; if (is_file($flag) && filemtime($flag) > time() - 3600) return; @touch($flag);
  foreach (glob(m_dir('c') . '/*.bin') ?: [] as $f) {
    $c = bs_dec(file_get_contents($f)); if (!$c) continue;
    if (empty($c['members'])) { @unlink(m_efile($c['cid'])); @unlink($f); foreach ($c['blobs'] ?? [] as $b) m_blob_drop($b); continue; }
    if (!empty($c['ttl'])) { $cut = time() - (int)$c['ttl']; $h = m_lock($c['cid']); m_rewrite($c['cid'], function ($e) use ($cut) { return $e['t'] < $cut ? null : $e; }); m_unlock($h); }
  }
  foreach (glob(m_dir('b') . '/*', GLOB_ONLYDIR) ?: [] as $d) if (is_file("$d/open") && filemtime("$d/open") < time() - 86400) m_blob_drop(basename($d));   // never finished uploading
}
/** the messenger id of the author of a live public review posted under their name (signed in, name shown) */
function m_rev_author($revId) {
  $dir = dirname(__DIR__) . '/blacksheep-private/viatrix'; if (!is_dir($dir)) $dir = __DIR__ . '/_private/viatrix';
  if (!is_file("$dir/crowd.sqlite")) return '';
  try { $db = new PDO("sqlite:$dir/crowd.sqlite"); $q = $db->prepare("SELECT acc, showname, state FROM reviews WHERE id = ?"); $q->execute([$revId]); $r = $q->fetch(PDO::FETCH_ASSOC); }
  catch (Exception $e) { return ''; }
  if (!$r || $r['acc'] === '' || (int)$r['showname'] !== 1 || $r['state'] !== 'live') return '';
  return m_uload(m_uid_of($r['acc'])) ? m_uid_of($r['acc']) : '';
}
function m_blob_drop($bid) { $d = m_dir('b') . '/' . m_safe($bid); foreach (glob("$d/*") ?: [] as $f) @unlink($f); @rmdir($d); }

function bs_messenger_api($act, $in, $a) {
  if (mt_rand(1, 30) === 1) m_housekeeping();
  $me = m_me($a); $uid = $me['uid']; $me['find'] = false;

  if ($act === 'm_init') {
    if (isset($in['pub'])) { $p = m_safe($in['pub'], 120); if (strlen($p) >= 40) $me['pub'] = $p; }
    if (isset($in['kb'])) { $kb = (string)$in['kb']; if (strlen($kb) > 4096) bs_json(['error' => 'Key backup too large.'], 413); $me['kb'] = preg_replace('~[^a-zA-Z0-9_.:-]~', '', $kb); }
    m_usave($me);
    bs_json(['ok' => true, 'uid' => $uid, 'pin' => $me['pin'], 'pub' => $me['pub'], 'kb' => $me['kb'], 'find' => (bool)$me['find'], 'name' => $me['name'], 'username' => $me['username'], 'status' => $me['status']]);
  }
  // Nick (Dec 8 2026): no username search. Friends are added by PIN or QR code, which only the owner shares,
  // or with one request from a public review or comment the other person posted with their name shown.
  if ($act === 'm_find') bs_json(['ok' => true, 'find' => false]);
  if ($act === 'm_status') {
    $clean = function ($s) { $m = in_array($s['mode'] ?? '', ['auto', 'manual', 'off'], true) ? $s['mode'] : 'auto'; return ['mode' => $m, 'text' => bs_clean($s['text'] ?? '', 80)]; };
    if (isset($in['def'])) { $auto = $me['status']['def']['auto'] ?? ''; $at = $me['status']['def']['auto_t'] ?? 0; $me['status']['def'] = $clean($in['def']) + ['auto' => $auto, 'auto_t' => $at]; }
    if (isset($in['cid'])) { $cid = m_safe($in['cid']); if (!empty($in['clear'])) unset($me['status']['per'][$cid]); elseif (isset($in['per'])) $me['status']['per'][$cid] = $clean($in['per']); }
    if (isset($in['auto'])) { $me['status']['def']['auto'] = bs_clean($in['auto'], 80); $me['status']['def']['auto_t'] = time(); }
    m_usave($me); bs_json(['ok' => true, 'status' => $me['status']]);
  }
  if ($act === 'm_search') bs_json(['error' => 'Friends are added with their PIN or QR code.'], 410);
  if ($act === 'm_pin') {
    if (!bs_rate_ok('mpin-' . $uid, 20, 600)) bs_json(['error' => 'Too many tries. Please wait a few minutes.'], 429);
    $pin = strtoupper(m_safe($in['pin'] ?? '', 8)); $id = is_file(m_dir('pin') . "/$pin") ? trim(file_get_contents(m_dir('pin') . "/$pin")) : '';
    $o = $id ? m_uload($id) : null; if (!$o || $id === $uid || m_blocked($o, $uid)) bs_json(['error' => 'No one has that PIN.'], 404);
    bs_json(['ok' => true, 'person' => m_card($o) + ['state' => $me['contacts'][$id]['s'] ?? '', 'pin' => $pin]]);
  }
  if ($act === 'm_contact') {   // op: req | ok | no | remove | block | unblock
    $id = m_safe($in['uid'] ?? '', 24); $op = (string)($in['op'] ?? '');
    if ($op === 'req') {   // who: from their PIN, or from a public review they posted under their name
      $pin = strtoupper(m_safe($in['pin'] ?? '', 8)); $via = (int)($in['rev'] ?? 0); $id = '';
      if ($pin !== '' && is_file(m_dir('pin') . "/$pin")) $id = trim(file_get_contents(m_dir('pin') . "/$pin"));
      elseif ($via > 0) { $id = m_rev_author($via); if ($id === '') bs_json(['error' => 'That person can only be added with their PIN or QR code.'], 403); }
      else bs_json(['error' => 'Friends are added with their PIN or QR code.'], 403);
    }
    $o = $id && $id !== $uid ? m_uload($id) : null;
    if (!$o) bs_json(['error' => 'That person is no longer on Viatrix.'], 404);
    $mine = $me['contacts'][$id]['s'] ?? ''; $theirs = $o['contacts'][$uid]['s'] ?? '';
    if ($op === 'req') {
      if (!bs_rate_ok('mreq-' . $uid, 40, 86400)) bs_json(['error' => 'Too many friend requests today.'], 429);
      if ($theirs === 'blocked') bs_json(['ok' => true, 'state' => 'out']);   // quietly: a blocked request never arrives
      // one request at a time: if it's declined, another may be sent later; blocking stops them for good
      if ($mine === 'out') bs_json(['error' => 'Your friend request is still waiting for an answer.'], 409);
      if ($mine === 'in' || $theirs === 'out') { $me['contacts'][$id] = ['s' => 'ok', 't' => time()]; $o['contacts'][$uid] = ['s' => 'ok', 't' => time()]; m_push($id, ['k' => 'contact_ok', 'from' => $uid, 'name' => $me['name']]); }
      elseif ($mine !== 'ok') { $me['contacts'][$id] = ['s' => 'out', 't' => time()]; $o['contacts'][$uid] = ['s' => 'in', 't' => time()]; m_push($id, ['k' => 'contact_req', 'from' => $uid, 'name' => $me['name']]); }
    } elseif ($op === 'ok' && $mine === 'in') { $me['contacts'][$id] = ['s' => 'ok', 't' => time()]; $o['contacts'][$uid] = ['s' => 'ok', 't' => time()]; m_push($id, ['k' => 'contact_ok', 'from' => $uid, 'name' => $me['name']]); }
    elseif ($op === 'no' || $op === 'remove') { unset($me['contacts'][$id]); if ($theirs !== 'blocked') unset($o['contacts'][$uid]); }
    elseif ($op === 'block') { $me['contacts'][$id] = ['s' => 'blocked', 't' => time()]; if ($theirs !== 'blocked') unset($o['contacts'][$uid]); }
    elseif ($op === 'unblock' && $mine === 'blocked') unset($me['contacts'][$id]);
    m_usave($me); m_usave($o); bs_json(['ok' => true, 'state' => $me['contacts'][$id]['s'] ?? '']);
  }
  if ($act === 'm_contacts') {
    // trusted friends from Follow me count as contacts too
    foreach ($a['friends'] ?? [] as $f) { $p = $f['follower'] ?? ''; if ($p !== '' && ($f['status'] ?? '') === 'ok') { $id = m_uid_of($p); if (!isset($me['contacts'][$id]) && m_uload($id)) $me['contacts'][$id] = ['s' => 'ok', 't' => time()]; } }
    foreach (array_keys($a['following'] ?? []) as $p) { $id = m_uid_of($p); if (!isset($me['contacts'][$id]) && m_uload($id)) $me['contacts'][$id] = ['s' => 'ok', 't' => time()]; }
    m_usave($me); $out = [];
    foreach ($me['contacts'] as $id => $c) { $o = m_uload($id); if (!$o) continue; $out[] = m_card($o, m_direct_cid($uid, $id)) + ['state' => $c['s']]; }
    bs_json(['ok' => true, 'contacts' => $out]);
  }
  if ($act === 'm_photo') {
    $id = m_safe($in['uid'] ?? '', 24); $o = m_uload($id); if (!$o || !(m_is_contact($me, $id) || !empty($o['find']))) bs_json(['error' => 'Not found'], 404);
    $acc = bs_acc_load_id($o['acc']); bs_json(['ok' => true, 'photo' => $acc['nav']['photo'] ?? '']);
  }

  // ---- chats ----
  if ($act === 'm_conv_new') {
    $type = ($in['type'] ?? '') === 'group' ? 'group' : 'direct';
    $members = array_values(array_unique(array_map(function ($x) { return m_safe($x, 24); }, (array)($in['members'] ?? []))));
    $members = array_values(array_filter($members, function ($x) use ($uid) { return $x !== '' && $x !== $uid; }));
    foreach ($members as $m) if (!m_is_contact($me, $m)) bs_json(['error' => 'You can only start chats with your Viatrix friends.'], 403);
    if ($type === 'direct' && count($members) !== 1) bs_json(['error' => 'Pick one friend.'], 422);
    if ($type === 'group' && (count($members) < 1 || count($members) > M_GROUP_MAX - 1)) bs_json(['error' => 'A group holds up to ' . M_GROUP_MAX . ' people.'], 422);
    $cid = $type === 'direct' ? m_direct_cid($uid, $members[0]) : 'g' . bin2hex(random_bytes(15));
    $h = m_lock($cid); $c = m_cload($cid);
    if (!$c) {
      $keys = []; foreach ((array)($in['keys'] ?? []) as $k => $v) $keys[m_safe($k, 24)] = ['w' => m_safe($v, 400), 'by' => $uid];
      $c = ['cid' => $cid, 'type' => $type, 'name' => bs_clean($in['name'] ?? '', 60), 'members' => array_merge([$uid], $members), 'admins' => [$uid],
        'keys' => $keys, 'kv' => 1, 'ttl' => 0, 'seq' => 0, 'rc' => [], 'convoy' => !empty($in['convoy']), 'created' => time(), 'blobs' => []];
      m_csave($c);
    } elseif (!in_array($uid, $c['members'], true)) { $c['members'][] = $uid; m_csave($c); }   // came back to a direct chat they had left
    m_unlock($h);
    foreach ($c['members'] as $m) { $u = $m === $uid ? $me : m_uload($m); if (!$u) continue; if (!isset($u['convs'][$cid])) $u['convs'][$cid] = ['j' => time()]; unset($u['convs'][$cid]['gone']); m_usave($u); if ($m === $uid) $me = $u; }
    bs_json(['ok' => true, 'cid' => $cid]);
  }
  $cid = m_safe($in['cid'] ?? ''); $c = $cid !== '' ? m_cload($cid) : null;
  $member = $c && in_array($uid, $c['members'], true);
  if (in_array($act, ['m_conv_update', 'm_conv_leave', 'm_send', 'm_read', 'm_typing', 'm_conv_set', 'm_keys'], true) && !$member) bs_json(['error' => 'That chat is no longer available.'], 404);

  if ($act === 'm_conv_update') {
    $admin = $c['type'] === 'direct' || in_array($uid, $c['admins'], true);
    $h = m_lock($cid); $c = m_cload($cid); $note = [];
    if (isset($in['ttl'])) { $c['ttl'] = max(0, min(31536000, (int)$in['ttl'])); $note[] = 'ttl'; }
    if ($admin && isset($in['name']) && $c['type'] === 'group') { $c['name'] = bs_clean($in['name'], 60); $note[] = 'name'; }
    if ($admin && isset($in['convoy'])) $c['convoy'] = !empty($in['convoy']);
    if ($admin && !empty($in['add']) && $c['type'] === 'group') foreach ((array)$in['add'] as $m) { $m = m_safe($m, 24); if ($m && m_is_contact($me, $m) && !in_array($m, $c['members'], true) && count($c['members']) < M_GROUP_MAX) { $c['members'][] = $m; $u = m_uload($m); if ($u) { $u['convs'][$cid] = ['j' => time()]; m_usave($u); m_push($m, ['k' => 'added', 'cid' => $cid, 'name' => $me['name']]); } $note[] = 'add'; } }
    if ($admin && !empty($in['remove']) && $c['type'] === 'group') foreach ((array)$in['remove'] as $m) { $m = m_safe($m, 24); $c['members'] = array_values(array_diff($c['members'], [$m])); unset($c['keys'][$m]); $note[] = 'remove'; }
    if ($admin && !empty($in['admin'])) { $m = m_safe($in['admin'], 24); if (in_array($m, $c['members'], true) && !in_array($m, $c['admins'], true)) $c['admins'][] = $m; }
    // new key version (after someone leaves) or keys sealed for new or re-keyed members; any member may seal the key for others
    if (!empty($in['kv']) && (int)$in['kv'] > $c['kv']) { $c['kv'] = (int)$in['kv']; $c['keys'] = []; }
    foreach ((array)($in['keys'] ?? []) as $k => $v) { $k = m_safe($k, 24); if (in_array($k, $c['members'], true)) $c['keys'][$k] = ['w' => m_safe($v, 400), 'by' => $uid, 'kv' => $c['kv']]; }
    m_csave($c); m_unlock($h);
    if ($note) foreach ($c['members'] as $m) if ($m !== $uid) m_push($m, ['k' => 'conv', 'cid' => $cid]);
    bs_json(['ok' => true]);
  }
  if ($act === 'm_keys') {   // seal the chat key for members whose key is missing or out of date
    $h = m_lock($cid); $c = m_cload($cid);
    foreach ((array)($in['keys'] ?? []) as $k => $v) { $k = m_safe($k, 24); if (in_array($k, $c['members'], true)) $c['keys'][$k] = ['w' => m_safe($v, 400), 'by' => $uid, 'kv' => (int)($in['kv'] ?? $c['kv'])]; }
    m_csave($c); m_unlock($h); bs_json(['ok' => true]);
  }
  if ($act === 'm_conv_leave') {   // leaving a group, or deleting a chat: it goes from this user's list for good
    $h = m_lock($cid); $c = m_cload($cid);
    $c['members'] = array_values(array_diff($c['members'], [$uid])); $c['admins'] = array_values(array_diff($c['admins'], [$uid])); unset($c['keys'][$uid]);
    if ($c['type'] === 'group' && !$c['admins'] && $c['members']) $c['admins'] = [$c['members'][0]];
    m_csave($c); m_unlock($h); unset($me['convs'][$cid]); m_usave($me);
    if (!$c['members']) m_housekeeping();
    foreach ($c['members'] as $m) m_push($m, ['k' => 'conv', 'cid' => $cid]);
    bs_json(['ok' => true]);
  }
  if ($act === 'm_send') {
    if (!bs_rate_ok('msend-' . $uid, 600, 3600)) bs_json(['error' => 'Too many messages right now. Please slow down a little.'], 429);
    $k = (string)($in['k'] ?? 'msg');
    if (!in_array($k, ['msg', 'edit', 'del', 'react', 'vote', 'ping', 'live', 'sys'], true)) bs_json(['error' => 'Unknown message kind.'], 422);
    $ct = preg_replace('~[^a-zA-Z0-9_.:-]~', '', (string)($in['ct'] ?? '')); if (strlen($ct) > 200000) bs_json(['error' => 'That message is too long.'], 413);
    $ref = m_safe($in['ref'] ?? '', 40); $id = m_safe($in['id'] ?? '', 40); if ($id === '') $id = bin2hex(random_bytes(10));
    if ($c['type'] === 'direct') { $other = array_values(array_diff($c['members'], [$uid]))[0] ?? ''; $ou = $other ? m_uload($other) : null; if ($ou && m_blocked($ou, $uid)) bs_json(['ok' => true, 'seq' => 0, 't' => time()]); }
    $h = m_lock($cid); $c = m_cload($cid);
    if ($k === 'edit' || $k === 'del') {
      $target = null; foreach (m_events($cid, 0, 100000) as $e) if (($e['id'] ?? '') === $ref) $target = $e;
      if (!$target || $target['f'] !== $uid) { m_unlock($h); bs_json(['error' => 'You can only change your own messages.'], 403); }
      if ($k === 'edit' && time() - $target['t'] > M_EDIT_WINDOW) { m_unlock($h); bs_json(['error' => 'Messages can be edited for 15 minutes after sending.'], 422); }
      if ($k === 'del') {
        if (time() - $target['t'] > M_DEL_WINDOW) { m_unlock($h); bs_json(['error' => 'Messages can be deleted for everyone for 48 hours after sending.'], 422); }
        m_rewrite($cid, function ($e) use ($ref) { if (($e['id'] ?? '') === $ref || (($e['r'] ?? '') === $ref && $e['k'] === 'edit')) { $e['ct'] = ''; $e['gone'] = 1; } return $e; });
        foreach ((array)($in['blobs'] ?? []) as $b) { m_blob_drop(m_safe($b)); $c['blobs'] = array_values(array_diff($c['blobs'] ?? [], [m_safe($b)])); }
      }
    }
    if ($k === 'msg') foreach ((array)($in['blobs'] ?? []) as $b) { $b = m_safe($b); if ($b !== '' && !in_array($b, $c['blobs'] ?? [], true)) $c['blobs'][] = $b; }
    $c['seq'] = (int)$c['seq'] + 1; $e = ['s' => $c['seq'], 'id' => $id, 'f' => $uid, 't' => time(), 'k' => $k, 'ct' => $ct, 'kv' => (int)($in['kv'] ?? $c['kv'])];
    if ($ref !== '') $e['r'] = $ref;
    file_put_contents(m_efile($cid), json_encode($e, JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
    $c['rc'][$uid] = ['d' => $c['seq'], 'r' => $c['seq']]; m_csave($c); m_unlock($h);
    if (in_array($k, ['msg', 'ping', 'react', 'vote', 'live'], true)) foreach ($c['members'] as $m) {
      if ($m === $uid) continue; $mu = m_uload($m); if (!$mu || !empty($mu['convs'][$cid]['muted']) && $k !== 'ping') continue;
      m_push($m, ['k' => $k, 'cid' => $cid, 'from' => $uid, 'name' => $me['name'], 'id' => $id, 'group' => $c['type'] === 'group' ? $c['name'] : '']);
    }
    bs_json(['ok' => true, 'seq' => $e['s'], 't' => $e['t'], 'id' => $id]);
  }
  if ($act === 'm_read') {
    $h = m_lock($cid); $c = m_cload($cid); $s = min((int)$c['seq'], (int)($in['seq'] ?? 0));
    $r = $c['rc'][$uid] ?? ['d' => 0, 'r' => 0]; $r['r'] = max($r['r'], $s); $r['d'] = max($r['d'], $s); $c['rc'][$uid] = $r; m_csave($c); m_unlock($h);
    foreach ($c['members'] as $m) if ($m !== $uid) m_push($m, ['k' => 'rc', 'cid' => $cid, 'quiet' => 1]);
    unset($me['convs'][$cid]['unread']); m_usave($me); bs_json(['ok' => true]);
  }
  if ($act === 'm_typing') { $tf = m_dir('t') . "/$cid.json"; $tt = bs_jread($tf) ?: []; $tt[$uid] = time(); bs_jwrite($tf, $tt); bs_json(['ok' => true]); }
  if ($act === 'm_conv_set') {   // per user: pin, mute, mark unread, archive, clear history for me
    $s = $me['convs'][$cid] ?? ['j' => time()];
    foreach (['pinned', 'muted', 'unread', 'arch'] as $f) if (isset($in[$f])) { if ($in[$f]) $s[$f] = 1; else unset($s[$f]); }
    if (isset($in['clear'])) $s['clear'] = max((int)($s['clear'] ?? 0), (int)$in['clear']);
    $me['convs'][$cid] = $s; m_usave($me); bs_json(['ok' => true]);
  }
  if ($act === 'm_sync') {
    $cur = (array)($in['cur'] ?? []); $out = [];
    foreach ($me['convs'] as $id => $s) {
      $c = m_cload($id); if (!$c || !in_array($uid, $c['members'], true)) { unset($me['convs'][$id]); continue; }
      $since = max((int)($cur[$id] ?? 0), (int)($s['clear'] ?? 0));
      $ev = ((int)$c['seq'] > $since) ? m_events($id, $since) : [];
      if ($ev) { $h = m_lock($id); $c = m_cload($id); $r = $c['rc'][$uid] ?? ['d' => 0, 'r' => 0]; $r['d'] = max($r['d'], (int)end($ev)['s']); $c['rc'][$uid] = $r; m_csave($c); m_unlock($h); }
      $tt = bs_jread(m_dir('t') . "/$id.json") ?: []; $typing = []; foreach ($tt as $p => $t) if ($p !== $uid && $t > time() - 6) $typing[] = $p;
      $mem = []; foreach ($c['members'] as $m) { $u = $m === $uid ? $me : m_uload($m); if ($u) $mem[] = m_card($u, $id) + ['admin' => in_array($m, $c['admins'], true)]; }
      $out[] = ['cid' => $id, 'type' => $c['type'], 'name' => $c['name'], 'members' => $mem, 'key' => $c['keys'][$uid] ?? null, 'kv' => $c['kv'],
        'keyed' => array_keys($c['keys']), 'ttl' => (int)$c['ttl'], 'seq' => (int)$c['seq'], 'rc' => $c['rc'], 'typing' => $typing, 'convoy' => !empty($c['convoy']),
        'me' => $s, 'events' => $ev];
    }
    m_usave($me);
    $req = 0; foreach ($me['contacts'] as $x) if ($x['s'] === 'in') $req++;
    bs_json(['ok' => true, 'convs' => $out, 'requests' => $req, 'now' => time()]);
  }

  // ---- Viatrix calls (Dec 8 2026): set up through this server, sealed with the chat key; voice goes phone to phone,
  // encrypted (WebRTC DTLS-SRTP). Friends only, one to one chats only. Kept only while the call is being set up and
  // for 10 minutes after it ends.
  if ($act === 'm_call') {
    $op = (string)($in['op'] ?? ''); $callid = m_safe($in['call'] ?? '', 40); $f = m_dir('call') . '/' . $callid . '.json';
    foreach (glob(m_dir('call') . '/*.json') ?: [] as $old) if (filemtime($old) < time() - 600 && (bs_jread($old)['state'] ?? '') === 'end') @unlink($old);
    if ($op === 'ring') {
      if (!$c || !$member || $c['type'] !== 'direct') bs_json(['error' => 'Calls are between two friends.'], 403);
      $other = array_values(array_diff($c['members'], [$uid]))[0] ?? ''; $ou = $other ? m_uload($other) : null;
      if (!$ou || !m_is_contact($me, $other)) bs_json(['error' => 'You can only call your Viatrix friends.'], 403);
      if (m_blocked($ou, $uid)) bs_json(['ok' => true, 'call' => bin2hex(random_bytes(10)), 'quiet' => 1]);   // blocked: rings nowhere
      if (!bs_rate_ok('mcall-' . $uid, 60, 3600)) bs_json(['error' => 'Too many calls right now.'], 429);
      $callid = bin2hex(random_bytes(10));
      bs_jwrite(m_dir('call') . "/$callid.json", ['id' => $callid, 'cid' => $c['cid'], 'from' => $uid, 'to' => $other, 'offer' => preg_replace('~[^a-zA-Z0-9_.:-]~', '', (string)($in['ct'] ?? '')),
        'state' => 'ring', 't' => time(), 'q' => [$uid => [], $other => []]]);
      m_push($other, ['k' => 'call', 'call' => $callid, 'cid' => $c['cid'], 'from' => $uid, 'name' => $me['name']]);
      bs_json(['ok' => true, 'call' => $callid]);
    }
    $h = m_lock('call' . $callid); $cl = bs_jread($f);
    if (!$cl || ($cl['from'] !== $uid && $cl['to'] !== $uid)) { m_unlock($h); bs_json(['error' => 'That call has ended.'], 404); }
    $peer = $cl['from'] === $uid ? $cl['to'] : $cl['from']; $ct = preg_replace('~[^a-zA-Z0-9_.:-]~', '', (string)($in['ct'] ?? ''));
    $out = ['ok' => true, 'state' => $cl['state']];
    if ($op === 'answer' && $cl['to'] === $uid && $cl['state'] === 'ring') { $cl['state'] = 'live'; $cl['live'] = time(); $cl['q'][$peer][] = ['a' => $ct]; }
    elseif ($op === 'ice') $cl['q'][$peer][] = ['i' => $ct];
    elseif (in_array($op, ['end', 'decline', 'busy'], true)) { if ($cl['state'] !== 'end') { $cl['state'] = 'end'; $cl['why'] = $op; $cl['q'][$peer][] = ['e' => $op]; m_push($peer, ['k' => 'callend', 'call' => $callid, 'why' => $op]); } }
    elseif ($op === 'poll') { if ($cl['to'] === $uid) $out['offer'] = $cl['offer']; $out['cid'] = $cl['cid']; $out['from'] = $cl['from']; $out['q'] = $cl['q'][$uid] ?? []; $cl['q'][$uid] = [];
      if ($cl['state'] === 'ring' && time() - $cl['t'] > 45) { $cl['state'] = 'end'; $cl['why'] = 'missed'; $out['q'][] = ['e' => 'missed']; } }
    bs_jwrite($f, $cl); m_unlock($h); $out['state'] = $cl['state']; bs_json($out);
  }

  // ---- attachments: sealed on the phone, uploaded in parts ----
  if ($act === 'm_blob_put') {
    $bid = m_safe($in['bid'] ?? '', 40); $n = (int)($in['n'] ?? 0); $data = (string)($in['data'] ?? '');
    if (strlen($data) > M_CHUNK_MAX) bs_json(['error' => 'Part too large.'], 413);
    if ($bid === '') { if (!bs_rate_ok('mblob-' . $uid, 200, 86400)) bs_json(['error' => 'Too many attachments today.'], 429); $bid = bin2hex(random_bytes(16)); @mkdir(m_dir('b') . "/$bid", 0750, true); file_put_contents(m_dir('b') . "/$bid/open", $uid); }
    $d = m_dir('b') . "/$bid"; if (!is_dir($d) || trim((string)@file_get_contents("$d/open")) !== $uid) bs_json(['error' => 'Upload expired. Please try again.'], 404);
    $raw = base64_decode(strtr($data, '-_', '+/'), true); if ($raw === false) bs_json(['error' => 'Bad data.'], 422);
    $size = 0; foreach (glob("$d/p*") ?: [] as $f) $size += filesize($f); if ($size + strlen($raw) > M_BLOB_MAX) { m_blob_drop($bid); bs_json(['error' => 'Attachments can be up to 64 MB.'], 413); }
    file_put_contents("$d/p" . sprintf('%05d', $n), $raw);
    if (!empty($in['done'])) @rename("$d/open", "$d/owner");
    bs_json(['ok' => true, 'bid' => $bid]);
  }
  if ($act === 'm_blob_get') {
    $bid = m_safe($in['bid'] ?? '', 40); $n = (int)($in['n'] ?? 0); $f = m_dir('b') . "/$bid/p" . sprintf('%05d', $n);
    if (!is_file($f)) bs_json(['error' => 'That attachment is no longer available.'], 404);
    $parts = count(glob(m_dir('b') . "/$bid/p*") ?: []);
    bs_json(['ok' => true, 'data' => rtrim(strtr(base64_encode(file_get_contents($f)), '+/', '-_'), '='), 'parts' => $parts]);
  }
  bs_json(['error' => 'Unknown action'], 400);
}
