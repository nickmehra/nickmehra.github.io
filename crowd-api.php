<?php
/*
 * Viatrix crowd data (Dec 6 2026): hazard reports and live speeds from Viatrix's own drivers, Waze style.
 * Goes in the website root of blacksheepdigitalworks.ca (branch `blacksheep`) as /crowd-api.php.
 * Self contained: PHP 8 with PDO SQLite (standard on Hostinger). The database lives in the site's private folder
 * (blacksheep-private/viatrix, outside the web root, as bs-lib.php does), or a blocked _private folder if it can't be.
 *
 * Privacy: no account, name, email or IP is stored. Reports and votes carry a random code that changes every day (to stop
 * one phone voting twice or flooding reports); speed readings carry one that changes every 15 minutes. Readings are
 * deleted after 24 hours; before that their speeds alone (no code, no time) are folded into each road square's
 * "usual speed" list, which can't identify anyone.
 *
 * Actions (POST JSON): crowd_report, crowd_near, crowd_vote, crowd_probe, crowd_flow
 *
 * Reviews (Dec 6 2026): place ratings shared only between Viatrix users, moderated automatically with no manual queue.
 *   rev_submit, rev_place, rev_flag, rev_helpful, rev_delete, rev_mine
 *   Each install sends a random install id (rid); only a salted hash of it is stored. Blocking is done on the phone
 *   with an opaque author token. Automatic moderation, in order: visit check, rate limits, link/phone/email block,
 *   word filter (slurs refused, swearing masked), spam checks, optional AI check (if openai.key is in the private
 *   folder), then community flags that hide a review on their own, strikes that pause an author's notes.
 */
header('Content-Type: application/json');
header('Cache-Control: no-store');
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$act = $in['action'] ?? '';

// same private folder as the site's other server files (bs-lib.php): outside the web root, or blocked if it can't be
$dir = dirname(__DIR__) . '/blacksheep-private/viatrix';
if (!is_dir($dir) && !@mkdir($dir, 0750, true)) $dir = __DIR__ . '/_private/viatrix';
if (!is_dir($dir)) @mkdir($dir, 0750, true);
if (strpos($dir, __DIR__) === 0 && !is_file(dirname($dir) . '/.htaccess')) @file_put_contents(dirname($dir) . '/.htaccess', "Require all denied\n");
$db = new PDO("sqlite:$dir/crowd.sqlite");
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("PRAGMA journal_mode=WAL");
// PDO's execute([...]) sends every value as text, so numeric placeholders are CAST in the SQL below
$db->exec("CREATE TABLE IF NOT EXISTS reports (id INTEGER PRIMARY KEY AUTOINCREMENT, kind TEXT, lat REAL, lon REAL, heading REAL, at INTEGER, ttl INTEGER, up INTEGER DEFAULT 0, down INTEGER DEFAULT 0, code TEXT)");
$db->exec("CREATE INDEX IF NOT EXISTS r_pos ON reports(lat, lon)");
$db->exec("CREATE TABLE IF NOT EXISTS votes (rid INTEGER, code TEXT, PRIMARY KEY(rid, code))");
$db->exec("CREATE TABLE IF NOT EXISTS probes (cell TEXT, hb INTEGER, lat REAL, lon REAL, speed REAL, at INTEGER, code TEXT)");
$db->exec("CREATE INDEX IF NOT EXISTS p_cell ON probes(cell, hb, at)");
$db->exec("CREATE INDEX IF NOT EXISTS p_pos ON probes(lat, lon, at)");
$db->exec("CREATE TABLE IF NOT EXISTS usual (cell TEXT, hb INTEGER, speeds TEXT, PRIMARY KEY(cell, hb))");
// Dec 6 2026: business details from Viatrix drivers: arrivals (place, weekday, hour only) and two tap answers
$db->exec("CREATE TABLE IF NOT EXISTS biz_arr (place TEXT, dow INTEGER, hr INTEGER, wk INTEGER, code TEXT, PRIMARY KEY(place, wk, dow, hr, code))");
$db->exec("CREATE TABLE IF NOT EXISTS biz_ans (place TEXT, q TEXT, a TEXT, at INTEGER, code TEXT, PRIMARY KEY(place, q, code))");

$db->exec("CREATE TABLE IF NOT EXISTS reviews (id INTEGER PRIMARY KEY AUTOINCREMENT, place TEXT, name TEXT, lat REAL, lon REAL, author TEXT, up INTEGER, cats TEXT, tags TEXT, note TEXT, nick TEXT, at INTEGER, visit INTEGER, state TEXT DEFAULT 'live', flags REAL DEFAULT 0, helpful INTEGER DEFAULT 0)");
$db->exec("CREATE INDEX IF NOT EXISTS rv_place ON reviews(place, state, at)");
$db->exec("CREATE INDEX IF NOT EXISTS rv_author ON reviews(author, at)");
$db->exec("CREATE TABLE IF NOT EXISTS rev_marks (rid INTEGER, author TEXT, kind TEXT, reason TEXT, at INTEGER, PRIMARY KEY(rid, author, kind))");
$db->exec("CREATE TABLE IF NOT EXISTS authors (author TEXT PRIMARY KEY, first INTEGER, trust INTEGER DEFAULT 0, strikes INTEGER DEFAULT 0, muted_until INTEGER DEFAULT 0)");

$KINDS = ['crash'=>90,'police'=>45,'hazard'=>60,'pothole'=>10080,'stalled'=>60,'construction'=>4320,'closure'=>360,'ice'=>360,'flood'=>360,'camera'=>43200,'traffic'=>30,'animal'=>30];
$now = time();
function num($v, $lo, $hi) { return is_numeric($v) && $v >= $lo && $v <= $hi; }
function out($a) { echo json_encode($a); exit; }
$code = substr(preg_replace('/[^a-f0-9-]/i', '', $in['code'] ?? ''), 0, 40);

// housekeeping at most once every 10 minutes, on the next call after that (so nothing outlives its limit by much)
$hk = "$dir/housekeeping.txt";
if (!is_file($hk) || filemtime($hk) < $now - 600) {
    @touch($hk);
    $db->exec("DELETE FROM reports WHERE at + ttl * 60 < $now OR down >= up + 3");
    // fold readings older than 24 hours into each square's usual speeds (speeds only, last 200), then delete them
    $old = $db->query("SELECT cell, hb, GROUP_CONCAT(speed) s FROM probes WHERE at < " . ($now - 86400) . " GROUP BY cell, hb")->fetchAll(PDO::FETCH_ASSOC);
    $get = $db->prepare("SELECT speeds FROM usual WHERE cell = ? AND hb = CAST(? AS INTEGER)");
    $put = $db->prepare("INSERT OR REPLACE INTO usual (cell, hb, speeds) VALUES (?, CAST(? AS INTEGER), ?)");
    foreach ($old as $o) {
        $get->execute([$o['cell'], $o['hb']]); $cur = $get->fetchColumn();
        $all = array_merge($cur ? explode(',', $cur) : [], array_map(fn($v) => (string)round((float)$v, 1), explode(',', $o['s'])));
        $put->execute([$o['cell'], $o['hb'], implode(',', array_slice($all, -200))]);
    }
    $db->exec("DELETE FROM probes WHERE at < " . ($now - 86400));
}

switch ($act) {
case 'crowd_report':
    $k = $in['kind'] ?? '';
    if (!isset($KINDS[$k]) || !num($in['lat'] ?? null, -90, 90) || !num($in['lon'] ?? null, -180, 180) || $code === '') out(['ok' => false]);
    // one phone: at most 20 reports an hour
    $n = $db->prepare("SELECT COUNT(*) FROM reports WHERE code = ? AND at > CAST(? AS INTEGER)"); $n->execute([$code, $now - 3600]);
    if ($n->fetchColumn() >= 20) out(['ok' => false, 'error' => 'slow down']);
    // the same kind already reported within 150 m: count it as a confirmation instead
    $lat = +$in['lat']; $lon = +$in['lon']; $d = 0.0015;
    $q = $db->prepare("SELECT id FROM reports WHERE kind = ? AND lat BETWEEN CAST(? AS REAL) AND CAST(? AS REAL) AND lon BETWEEN CAST(? AS REAL) AND CAST(? AS REAL) AND at + ttl * 60 > CAST(? AS INTEGER) LIMIT 1");
    $q->execute([$k, $lat - $d, $lat + $d, $lon - $d * 1.5, $lon + $d * 1.5, $now]);
    if ($id = $q->fetchColumn()) { $db->prepare("UPDATE reports SET up = up + 1, at = ? WHERE id = ?")->execute([$now, $id]); out(['ok' => true, 'id' => (string)$id]); }
    $db->prepare("INSERT INTO reports (kind, lat, lon, heading, at, ttl, code) VALUES (?,?,?,?,?,?,?)")
       ->execute([$k, $lat, $lon, num($in['heading'] ?? null, 0, 360) ? +$in['heading'] : 0, $now, $KINDS[$k], $code]);
    out(['ok' => true, 'id' => (string)$db->lastInsertId()]);

case 'crowd_near':
    if (!num($in['lat'] ?? null, -90, 90) || !num($in['lon'] ?? null, -180, 180)) out(['reports' => []]);
    $r = min(50000, max(1000, +($in['r'] ?? 30000))); $dl = $r / 111000; $dn = $dl / max(.2, cos(deg2rad(+$in['lat'])));
    $q = $db->prepare("SELECT id, kind, lat, lon, heading, at, up, down FROM reports WHERE lat BETWEEN CAST(? AS REAL) AND CAST(? AS REAL) AND lon BETWEEN CAST(? AS REAL) AND CAST(? AS REAL) AND at + ttl * 60 > CAST(? AS INTEGER) AND down < up + 3 ORDER BY at DESC LIMIT 300");
    $q->execute([+$in['lat'] - $dl, +$in['lat'] + $dl, +$in['lon'] - $dn, +$in['lon'] + $dn, $now]);
    out(['reports' => array_map(fn($x) => ['id' => (string)$x['id'], 'kind' => $x['kind'], 'lat' => +$x['lat'], 'lon' => +$x['lon'], 'heading' => +$x['heading'], 'at' => +$x['at'], 'up' => +$x['up'], 'down' => +$x['down']], $q->fetchAll(PDO::FETCH_ASSOC))]);

case 'crowd_vote':
    $id = (int)($in['id'] ?? 0); if (!$id || $code === '') out(['ok' => false]);
    try { $db->prepare("INSERT INTO votes (rid, code) VALUES (?, ?)")->execute([$id, $code]); } catch (Exception $e) { out(['ok' => true, 'dup' => true]); }
    if (!empty($in['still'])) $db->prepare("UPDATE reports SET up = up + 1, at = ? WHERE id = ?")->execute([$now, $id]);
    else $db->prepare("UPDATE reports SET down = down + 1 WHERE id = ?")->execute([$id]);
    out(['ok' => true]);

case 'crowd_probe':
    if (!num($in['lat'] ?? null, -90, 90) || !num($in['lon'] ?? null, -180, 180) || !num($in['speed'] ?? null, 0, 90) || $code === '') out(['ok' => false]);
    // at most one sample every 20 s per phone
    $n = $db->prepare("SELECT COUNT(*) FROM probes WHERE code = ? AND at > CAST(? AS INTEGER)"); $n->execute([$code, $now - 20]);
    if ($n->fetchColumn() > 0) out(['ok' => true]);
    $lat = +$in['lat']; $lon = +$in['lon'];
    $cell = round($lat, 3) . ',' . round($lon, 3);              // about 100 m squares
    $hb = (int)floor(((+($in['heading'] ?? 0)) % 360) / 45);    // 8 directions
    $db->prepare("INSERT INTO probes (cell, hb, lat, lon, speed, at, code) VALUES (?,?,?,?,?,?,?)")->execute([$cell, $hb, $lat, $lon, +$in['speed'], $now, $code]);
    out(['ok' => true]);

case 'crowd_flow':
    // slow sections: squares where drivers in the last 10 minutes (2+ phones) are well below that square's usual speed
    if (!num($in['lat'] ?? null, -90, 90) || !num($in['lon'] ?? null, -180, 180)) out(['slow' => []]);
    $r = min(50000, max(1000, +($in['r'] ?? 30000))); $dl = $r / 111000; $dn = $dl / max(.2, cos(deg2rad(+$in['lat'])));
    $q = $db->prepare("SELECT cell, hb, AVG(lat) la, AVG(lon) lo, AVG(speed) v, COUNT(DISTINCT code) n FROM probes
        WHERE lat BETWEEN CAST(? AS REAL) AND CAST(? AS REAL) AND lon BETWEEN CAST(? AS REAL) AND CAST(? AS REAL) AND at > CAST(? AS INTEGER) GROUP BY cell, hb HAVING n >= 2 LIMIT 2000");
    $q->execute([+$in['lat'] - $dl, +$in['lat'] + $dl, +$in['lon'] - $dn, +$in['lon'] + $dn, $now - 600]);
    $usual = $db->prepare("SELECT speeds FROM usual WHERE cell = ? AND hb = CAST(? AS INTEGER)");
    $recent = $db->prepare("SELECT GROUP_CONCAT(speed) FROM probes WHERE cell = ? AND hb = CAST(? AS INTEGER)");
    $slow = [];
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $usual->execute([$c['cell'], $c['hb']]); $recent->execute([$c['cell'], $c['hb']]);
        $sp = array_map('floatval', array_filter(array_merge(explode(',', (string)$usual->fetchColumn()), explode(',', (string)$recent->fetchColumn())), 'strlen'));
        if (count($sp) < 6) continue;
        rsort($sp); $free = $sp[(int)floor(count($sp) / 7)];         // about the 85th percentile speed of that square
        if ($free < 8) continue;                                    // not enough history, or a slow street anyway
        $s = 1 - (+$c['v'] / $free);
        if ($s >= .3) $slow[] = ['lat' => +$c['la'], 'lon' => +$c['lo'], 'heading' => $c['hb'] * 45 + 22.5, 'slow' => round(min(1, $s), 2)];
    }
    out(['slow' => $slow]);

// ---------------- business details (Dec 6 2026) ----------------
// arrivals: only the place, the weekday and the hour (local time sent by the phone), the week number and the daily code
// (so one phone counts once an hour); kept 8 weeks. Answers: one per place and question per daily code, kept 90 days.
case 'biz_arrive':
    $place = substr(preg_replace('/[^A-Za-z0-9:,._-]/', '', $in['place'] ?? ''), 0, 80);
    if ($place === '' || $code === '' || !num($in['dow'] ?? null, 0, 6) || !num($in['hr'] ?? null, 0, 23)) out(['ok' => false]);
    $db->prepare("INSERT OR IGNORE INTO biz_arr (place, dow, hr, wk, code) VALUES (?, CAST(? AS INTEGER), CAST(? AS INTEGER), CAST(? AS INTEGER), ?)")
       ->execute([$place, (int)$in['dow'], (int)$in['hr'], intdiv($now, 604800), $code]);
    if (mt_rand(1, 30) === 1) { $db->exec("DELETE FROM biz_arr WHERE wk < " . (intdiv($now, 604800) - 8)); $db->exec("DELETE FROM biz_ans WHERE at < " . ($now - 90 * 86400)); }
    out(['ok' => true]);
case 'biz_answer':
    $place = substr(preg_replace('/[^A-Za-z0-9:,._-]/', '', $in['place'] ?? ''), 0, 80);
    $Q = ['open' => ['yes', 'no'], 'parking' => ['easy', 'busy', 'paid', 'truck']];
    $q = $in['q'] ?? ''; $a = $in['a'] ?? '';
    if ($place === '' || $code === '' || !isset($Q[$q]) || !in_array($a, $Q[$q], true)) out(['ok' => false]);
    $db->prepare("INSERT OR REPLACE INTO biz_ans (place, q, a, at, code) VALUES (?, ?, ?, ?, ?)")->execute([$place, $q, $a, $now, $code]);
    out(['ok' => true]);
case 'biz_info':
    $place = substr(preg_replace('/[^A-Za-z0-9:,._-]/', '', $in['place'] ?? ''), 0, 80);
    if ($place === '' || !num($in['dow'] ?? null, 0, 6)) out(['ok' => false]);
    $t = $db->prepare("SELECT COUNT(*) FROM biz_arr WHERE place = ?"); $t->execute([$place]); $total = (int)$t->fetchColumn();
    $hours = array_fill(0, 24, 0);
    if ($total >= 10) {   // too few arrivals say nothing useful, and could point at one person
        $h = $db->prepare("SELECT hr, COUNT(*) n FROM biz_arr WHERE place = ? AND dow = CAST(? AS INTEGER) GROUP BY hr"); $h->execute([$place, (int)$in['dow']]);
        foreach ($h->fetchAll(PDO::FETCH_ASSOC) as $r) $hours[(int)$r['hr']] = (int)$r['n'];
    }
    $ans = [];
    $q = $db->prepare("SELECT q, a, COUNT(*) n FROM biz_ans WHERE place = ? AND at > CAST(? AS INTEGER) GROUP BY q, a"); $q->execute([$place, $now - 90 * 86400]);
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) if ((int)$r['n'] >= 3) $ans[$r['q']][$r['a']] = (int)$r['n'];
    out(['ok' => true, 'arrivals' => $total, 'hours' => $total >= 10 ? $hours : null, 'answers' => (object)$ans]);

// ---------------- reviews ----------------
case 'rev_submit':
case 'rev_place':
case 'rev_flag':
case 'rev_helpful':
case 'rev_delete':
case 'rev_mine':
case 'rev_comment':
case 'rev_comments':
case 'rev_comment_delete':
case 'rev_comment_flag':
case 'rev_activity':
    require __DIR__ . '/crowd-reviews.php';
    reviews($db, $act, $in, $dir, $now);

default:
    out(['ok' => false, 'error' => 'unknown action']);
}
