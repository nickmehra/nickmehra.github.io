<?php
/*
 * Viatrix reviews (Dec 6 2026): place ratings shared only between Viatrix users. Loaded by crowd-api.php.
 * Goes next to crowd-api.php in the website root. Opening it directly does nothing.
 *
 * Moderation is automatic, with no manual queue:
 *   1. Only installs that arrived at the place (the app sends the arrival time) may rate it, within 30 days.
 *   2. One review per place per install (a new one replaces the old), 8 a day, 40 a month.
 *   3. Notes: 280 characters; links, emails, phone numbers and @handles are refused.
 *   4. Word filter with look-alike letters undone: slurs and threats refuse the note; swearing is masked.
 *   5. Spam checks: shouting, repeated characters, the same note pasted at several places.
 *   6. Optional AI check: if the private folder holds openai.key, notes go through OpenAI's moderation model;
 *      flagged notes are refused, and if the check is unreachable the note still goes through the steps above.
 *   7. Community flags: weighted by the flagger's trust; 2 weighted flags hide a note from new authors, 3 from
 *      trusted ones. A hidden review keeps its thumbs (no words left to harm) unless flagged as fake.
 *   8. Strikes: each hidden note is a strike; 3 strikes pause that author's notes for 90 days (thumbs still count).
 *   9. Trust grows by one for each note that stays up 7 days without flags, up to 5.
 *  10. Legal reports (defamation, privacy, "I own this business") hide the note at once and email the owner,
 *      the one step the law expects a person to look at.
 *
 * Names (Dec 6 2026, Nick): a signed in Viatrix user's review shows their in app username (the Viatrix profile name,
 * or the account username) with a verified check, since every Viatrix account proved its email (sign in code, or
 * Google with a verified email). They can choose "Post as Viatrix driver" instead and keep the check. Not signed in:
 * "Viatrix driver", no check. The name is looked up when reviews are shown, so a renamed account shows its new name and a deleted
 * account's reviews fall back to "Viatrix driver". Signed in, one review per place per account across phones.
 */
if (!function_exists('out')) { http_response_code(404); exit; }

function rv_salt($dir) {
    $f = "$dir/review-salt.txt";
    if (!is_file($f)) @file_put_contents($f, bin2hex(random_bytes(24)));
    return trim(@file_get_contents($f)) ?: 'viatrix';
}
function rv_author($in, $dir) {
    $rid = preg_replace('/[^a-f0-9]/i', '', $in['rid'] ?? '');
    if (strlen($rid) < 24) return '';
    return hash('sha256', rv_salt($dir) . '|' . strtolower($rid));
}
// opaque token for blocking on the phone: never reveals the install id or the stored hash
function rv_token($author, $dir) { return substr(hash('sha256', 'tok|' . rv_salt($dir) . '|' . $author), 0, 16); }

// undo look-alike letters and spacing tricks so "f.u.c.k" and "phuk" style spellings are caught
function rv_norm($t) {
    $t = mb_strtolower($t);
    $t = strtr($t, ['0'=>'o','1'=>'i','3'=>'e','4'=>'a','5'=>'s','7'=>'t','8'=>'b','@'=>'a','$'=>'s','!'=>'i','|'=>'i','€'=>'e','ph'=>'f']);
    $t = preg_replace('/[^a-z ]+/u', '', $t);
    return preg_replace('/(.)\1{2,}/', '$1$1', $t);
}
// words of a note, normalized; runs of single letters ("f u c k") are joined back into one word
function rv_words($t) {
    $out = []; $run = '';
    foreach (preg_split('/\s+/', rv_norm($t), -1, PREG_SPLIT_NO_EMPTY) as $w) {
        if (strlen($w) === 1) { $run .= $w; continue; }
        if ($run !== '') { $out[] = $run; $run = ''; }
        $out[] = $w;
    }
    if ($run !== '') $out[] = $run;
    return $out;
}
function rv_hit($w, $stems, $sfx) { foreach ($stems as $s) if (preg_match('/^' . $s . '(' . $sfx . ')?$/', $w)) return true; return false; }

// refused outright: slurs, and threats. Whole words only, so "spicy", "raccoon" or "Pakistani food" are fine.
// Kept short on purpose; the optional AI check covers the rest.
$GLOBALS['RV_SLURS'] = ['nigger','nigga','faggot','fagot','fag','retard','chink','spic','kike','paki','tranny','wetback','raghead','gook','coon'];
$GLOBALS['RV_THREAT'] = '/\b(i ?ll|im gonna|gonna|going to|will) (kill|shoot|stab|hurt|beat) (you|u|him|her|them|the staff|everyone)\b|\b(kys|kill yourself|kill urself|hang yourself)\b|\b(bomb|shoot up) (this|the) place\b/';
// masked, not refused: strong words anywhere inside a word, the rest as whole words
$GLOBALS['RV_INSIDE'] = ['fuck','fuk','shit','cunt','bitch'];
$GLOBALS['RV_WORDS'] = ['ass','asshole','bastard','dick','dickhead','piss','pissed','crap','damn','whore','slut','wtf','stfu','douche','douchebag','prick','twat','wanker','bollocks'];

function rv_check_note($note, $dir, &$why) {
    $why = '';
    if ($note === '') return '';
    if (mb_strlen($note) > 280) { $why = 'Keep it to 280 characters.'; return null; }
    if (preg_match('~(https?://|www\.|\.(com|ca|net|org|io|ly|co)\b)~i', $note)) { $why = 'Links are not allowed in reviews.'; return null; }
    if (preg_match('~[^\s@]+@[^\s@]+\.[a-z]{2,}~i', $note) || preg_match('~(^|\s)@\w{2,}~', $note)) { $why = 'Emails and handles are not allowed.'; return null; }
    if (preg_match('~(\d[\s().-]*){7,}~', $note)) { $why = 'Phone numbers are not allowed.'; return null; }
    foreach (rv_words($note) as $w) if (rv_hit($w, $GLOBALS['RV_SLURS'], 's|es|z|ed|ing')) { $why = 'That wording breaks the review rules.'; return null; }
    if (preg_match($GLOBALS['RV_THREAT'], implode(' ', rv_words($note)))) { $why = 'That wording breaks the review rules.'; return null; }
    $letters = preg_replace('/[^A-Za-z]/', '', $note);
    if (strlen($letters) >= 12 && strlen(preg_replace('/[^A-Z]/', '', $letters)) / strlen($letters) > .7) $note = ucfirst(mb_strtolower($note));
    $note = preg_replace('/(.)\1{3,}/u', '$1$1$1', $note);
    // mask swearing word by word, keeping the first letter
    $note = preg_replace_callback('/[\p{L}\p{N}@$!|*]+(?:\.[\p{L}\p{N}@$!|*]+)*/u', function ($m) {
        $n = str_replace(' ', '', rv_norm($m[0])); $hit = false;
        foreach ($GLOBALS['RV_INSIDE'] as $w) if ($n !== '' && strpos($n, $w) !== false) $hit = true;
        if (!$hit && $n !== '') $hit = rv_hit($n, $GLOBALS['RV_WORDS'], 's|es|ed|ing|y');
        return $hit ? mb_substr($m[0], 0, 1) . str_repeat('•', max(2, mb_strlen($m[0]) - 1)) : $m[0];
    }, $note);
    // optional AI check (OpenAI moderation model), only when the key file exists
    $kf = "$dir/openai.key";
    if (is_file($kf) && function_exists('curl_init')) {
        $c = curl_init('https://api.openai.com/v1/moderations');
        curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . trim(file_get_contents($kf))],
            CURLOPT_POSTFIELDS => json_encode(['model' => 'omni-moderation-latest', 'input' => $note])]);
        $r = json_decode(curl_exec($c) ?: '', true); curl_close($c);
        if (!empty($r['results'][0]['flagged'])) { $why = 'That wording breaks the review rules.'; return null; }
    }
    return trim($note);
}

// the signed in account behind the request, if the app sent its sign in token (same token as app-api.php)
function rv_account() {
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($h === '' || !is_file(__DIR__ . '/bs-accounts.php')) return null;
    require_once __DIR__ . '/bs-accounts.php';
    [$a] = bs_dev_auth();
    return $a ?: null;
}
// the account behind a review: null if it no longer exists; name is the in app username (filtered like a note) or null
function rv_public_name($accId, $dir) {
    static $cache = [];
    if (array_key_exists($accId, $cache)) return $cache[$accId];
    if (!function_exists('bs_acc_load_id')) { if (!is_file(__DIR__ . '/bs-accounts.php')) return $cache[$accId] = null; require_once __DIR__ . '/bs-accounts.php'; }
    $a = bs_acc_load_id($accId);
    if (!$a) return $cache[$accId] = null;
    $nav = $a['nav'] ?? [];
    $w = '';
    foreach ([trim((string)($nav['username'] ?? '')), trim((string)($a['username'] ?? ''))] as $n) {
        $n = mb_substr(preg_replace('/[\x00-\x1F\x7F<>]+/u', '', $n), 0, 30);
        if ($n !== '' && strpos($n, '@') === false && rv_check_note($n, '', $w) === $n)
            return $cache[$accId] = ['ok' => true, 'name' => $n, 'font' => (string)($nav['font'] ?? ''), 'color' => (int)($nav['color'] ?? 0), 'avatar' => (string)($nav['avatar'] ?? '')];
    }
    return $cache[$accId] = ['ok' => true, 'name' => null];   // a real, verified account with no name that can be shown
}

function rv_mail_owner($subject, $body) {
    // the site's own contact address; Hostinger's PHP mail() sends from the domain
    @mail('info@blacksheepdigitalworks.ca', $subject, $body, "From: Viatrix <no-reply@blacksheepdigitalworks.ca>\r\n");
}

function reviews($db, $act, $in, $dir, $now) {
    try { $db->exec("ALTER TABLE reviews ADD COLUMN acc TEXT DEFAULT ''"); $db->exec("ALTER TABLE reviews ADD COLUMN showname INTEGER DEFAULT 1"); } catch (Exception $e) {}
    $acc = rv_account(); $accId = $acc ? bs_acc_id($acc['email']) : '';
    // signed in: the account is the author on every phone; otherwise the install
    $author = $accId !== '' ? hash('sha256', rv_salt($dir) . '|acc|' . $accId) : rv_author($in, $dir);
    $place = substr(preg_replace('/[^A-Za-z0-9:,._-]/', '', $in['place'] ?? ''), 0, 80);
    $CATS = ['food','service','clean','value','parking','washrooms','access','wait','staff','atmosphere','fuel','truck'];

    // trust upkeep, about once in 40 calls: notes up 7 days with no flags add one trust, up to 5
    if (mt_rand(1, 40) === 1) {
        $db->exec("UPDATE authors SET trust = MIN(5, trust + 1) WHERE author IN (SELECT author FROM reviews WHERE state = 'live' AND note != '' AND flags = 0 AND at BETWEEN " . ($now - 8 * 86400) . " AND " . ($now - 7 * 86400) . ")");
        $db->exec("DELETE FROM reviews WHERE state = 'hidden' AND at < " . ($now - 30 * 86400));
    }

    switch ($act) {
    case 'rev_submit':
        if ($author === '' || $place === '' || !num($in['lat'] ?? null, -90, 90) || !num($in['lon'] ?? null, -180, 180)) out(['ok' => false, 'error' => 'Missing place.']);
        // 1. arrival check: the app sends when it arrived; ratings open for 30 days after
        $visit = (int)($in['visit'] ?? 0);
        if ($visit <= 0 || $visit > $now + 300 || $visit < $now - 30 * 86400) out(['ok' => false, 'error' => 'Rate places within 30 days of arriving with Viatrix.']);
        $db->prepare("INSERT OR IGNORE INTO authors (author, first) VALUES (?, ?)")->execute([$author, $now]);
        $a = $db->prepare("SELECT trust, strikes, muted_until FROM authors WHERE author = ?"); $a->execute([$author]); $au = $a->fetch(PDO::FETCH_ASSOC);
        // 2. rate limits
        $n = $db->prepare("SELECT COUNT(*) FROM reviews WHERE author = ? AND at > CAST(? AS INTEGER) AND place != ?");
        $n->execute([$author, $now - 86400, $place]); if ($n->fetchColumn() >= 8) out(['ok' => false, 'error' => 'That is plenty for today. Try again tomorrow.']);
        $n->execute([$author, $now - 30 * 86400, $place]); if ($n->fetchColumn() >= 40) out(['ok' => false, 'error' => 'Monthly review limit reached.']);
        $up = !empty($in['up']) ? 1 : 0;
        $cats = []; foreach ((array)($in['cats'] ?? []) as $k => $v) if (in_array($k, $CATS, true)) $cats[$k] = $v > 0 ? 1 : -1;
        $tags = implode(',', array_slice(array_filter(array_map(fn($t) => substr(preg_replace('/[^a-z_]/', '', strtolower($t)), 0, 24), (array)($in['tags'] ?? []))), 0, 6));
        // 3 to 6. the note
        $note = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($in['note'] ?? '')));
        if ($note !== '' && $au['muted_until'] > $now) out(['ok' => false, 'error' => 'Notes are paused on this phone for now. Thumbs and tags still count.', 'muted' => true]);
        $why = ''; $clean = rv_check_note($note, $dir, $why);
        if ($clean === null) out(['ok' => false, 'error' => $why]);
        $nick = '';   // no free typed names: only a signed in account's username is shown (no look alike impersonation)
        $show = ($accId !== '' && (!isset($in['show_name']) || !empty($in['show_name']))) ? 1 : 0;
        // the same note pasted at three or more places in a week is spam
        if ($clean !== '') {
            $d = $db->prepare("SELECT COUNT(*) FROM reviews WHERE author = ? AND note = ? AND place != ? AND at > CAST(? AS INTEGER)");
            $d->execute([$author, $clean, $place, $now - 7 * 86400]); if ($d->fetchColumn() >= 2) out(['ok' => false, 'error' => 'Write something about this place.']);
        }
        // one review per place: a new one replaces the old
        $db->prepare("DELETE FROM reviews WHERE author = ? AND place = ?")->execute([$author, $place]);
        $db->prepare("INSERT INTO reviews (place, name, lat, lon, author, up, cats, tags, note, nick, at, visit, acc, showname) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
           ->execute([$place, mb_substr((string)($in['name'] ?? ''), 0, 80), +$in['lat'], +$in['lon'], $author, $up, json_encode($cats), $tags, $clean, $nick, $now, $visit, $accId, $show]);
        out(['ok' => true, 'id' => (string)$db->lastInsertId(), 'note' => $clean, 'masked' => $clean !== $note]);

    case 'rev_place':
        if ($place === '') out(['ok' => false]);
        $since = $now - 365 * 86400;   // the last 12 months, like the big map apps
        $q = $db->prepare("SELECT id, author, up, cats, tags, note, nick, at, state, helpful, acc, showname FROM reviews WHERE place = ? AND at > CAST(? AS INTEGER) AND state != 'fake' ORDER BY at DESC LIMIT 500");
        $q->execute([$place, $since]); $rows = $q->fetchAll(PDO::FETCH_ASSOC);
        $total = count($rows); $ups = 0; $cat = []; $tag = []; $list = [];
        foreach ($rows as $r) {
            $ups += $r['up'];
            foreach (json_decode($r['cats'], true) ?: [] as $k => $v) { $cat[$k][0] = ($cat[$k][0] ?? 0) + ($v > 0 ? 1 : 0); $cat[$k][1] = ($cat[$k][1] ?? 0) + 1; }
            foreach (array_filter(explode(',', $r['tags'])) as $t) $tag[$t] = ($tag[$t] ?? 0) + 1;
            $pa = ($r['state'] === 'live' && $r['note'] !== '' && $r['acc'] !== '') ? rv_public_name($r['acc'], $dir) : null;
            $pn = ($pa && $r['showname'] && $pa['name'] !== null) ? $pa : null;
            if ($r['state'] === 'live' && $r['note'] !== '') $list[] = ['id' => (string)$r['id'], 'who' => rv_token($r['author'] . '|' . $r['showname'], $dir),   // a named and an unnamed review never share a token
                'nick' => $pn['name'] ?? 'Viatrix driver', 'verified' => $pa !== null, 'font' => $pn['font'] ?? '', 'color' => $pn['color'] ?? 0, 'avatar' => $pn['avatar'] ?? '',
                'up' => (bool)$r['up'], 'tags' => array_values(array_filter(explode(',', $r['tags']))), 'note' => $r['note'], 'at' => +$r['at'], 'helpful' => +$r['helpful'], 'mine' => $author !== '' && $r['author'] === $author,
                'comments' => (function () use ($db, $r) { try { $c = $db->prepare("SELECT COUNT(*) FROM rev_comments WHERE rid = ? AND state = 'live'"); $c->execute([$r['id']]); return (int)$c->fetchColumn(); } catch (Exception $e) { return 0; } })()];
        }
        // helpful notes first, newer ones break ties
        usort($list, fn($a, $b) => ($b['helpful'] * 86400 * 14 + $b['at']) <=> ($a['helpful'] * 86400 * 14 + $a['at']));
        arsort($tag);
        $cats = []; foreach ($cat as $k => $v) if ($v[1] >= 3) $cats[$k] = ['pct' => (int)round(100 * $v[0] / $v[1]), 'n' => $v[1]];
        out(['ok' => true, 'total' => $total, 'pct' => $total >= 5 ? (int)round(100 * $ups / $total) : null, 'cats' => $cats,
             'tags' => array_slice($tag, 0, 8, true), 'reviews' => array_slice($list, 0, 30)]);

    case 'rev_helpful':
        $id = (int)($in['id'] ?? 0); if (!$id || $author === '') out(['ok' => false]);
        try { $db->prepare("INSERT INTO rev_marks (rid, author, kind, at) VALUES (?, ?, 'helpful', ?)")->execute([$id, $author, $now]); }
        catch (Exception $e) { out(['ok' => true, 'dup' => true]); }
        $db->prepare("UPDATE reviews SET helpful = helpful + 1 WHERE id = ? AND author != ?")->execute([$id, $author]);
        out(['ok' => true]);

    case 'rev_flag':
        $id = (int)($in['id'] ?? 0); $reason = substr(preg_replace('/[^a-z_]/', '', $in['reason'] ?? 'other'), 0, 20);
        if (!$id || $author === '') out(['ok' => false]);
        try { $db->prepare("INSERT INTO rev_marks (rid, author, kind, reason, at) VALUES (?, ?, 'flag', ?, ?)")->execute([$id, $author, $reason, $now]); }
        catch (Exception $e) { out(['ok' => true, 'dup' => true]); }
        $r = $db->prepare("SELECT r.*, COALESCE(a.trust, 0) trust FROM reviews r LEFT JOIN authors a ON a.author = r.author WHERE r.id = ?"); $r->execute([$id]); $rv = $r->fetch(PDO::FETCH_ASSOC);
        if (!$rv || $rv['author'] === $author) out(['ok' => true]);
        // 10. legal reports: hidden at once, owner emailed
        if (in_array($reason, ['legal', 'privacy', 'owner'], true)) {
            $db->prepare("UPDATE reviews SET state = 'hidden' WHERE id = ?")->execute([$id]);
            rv_mail_owner("Viatrix review report ($reason) #$id", "A review was hidden after a $reason report.\n\nPlace: {$rv['name']} ({$rv['place']})\nNote: {$rv['note']}\n\nIt stays hidden and is deleted after 30 days unless restored.");
            out(['ok' => true, 'hidden' => true]);
        }
        // 7. weighted community flags: a flagger new to Viatrix counts .7 (three of them hide a note), a trusted one up to double
        $f = $db->prepare("SELECT COALESCE(trust, 0) FROM authors WHERE author = ?"); $f->execute([$author]);
        $w = min(2, .7 + .3 * (int)$f->fetchColumn());
        $db->prepare("UPDATE reviews SET flags = flags + CAST(? AS REAL) WHERE id = ?")->execute([$w, $id]);
        $need = $rv['trust'] >= 3 ? 3 : 2;
        if ($rv['flags'] + $w >= $need && $rv['state'] === 'live') {
            $db->prepare("UPDATE reviews SET state = ? WHERE id = ?")->execute([$reason === 'fake' ? 'fake' : 'hidden', $id]);
            // 8. strikes pause the author's notes
            $db->prepare("UPDATE authors SET strikes = strikes + 1, trust = MAX(0, trust - 2) WHERE author = ?")->execute([$rv['author']]);
            $db->prepare("UPDATE authors SET muted_until = CAST(? AS INTEGER), strikes = 0 WHERE author = ? AND strikes >= 3")->execute([$now + 90 * 86400, $rv['author']]);
            out(['ok' => true, 'hidden' => true]);
        }
        out(['ok' => true]);

    case 'rev_delete':
        $id = (int)($in['id'] ?? 0); if ($author === '') out(['ok' => false]);
        if ($id) $db->prepare("DELETE FROM reviews WHERE id = ? AND author = ?")->execute([$id, $author]);
        elseif (!empty($in['all'])) { $db->prepare("DELETE FROM reviews WHERE author = ?")->execute([$author]); $db->prepare("DELETE FROM authors WHERE author = ?")->execute([$author]); }
        out(['ok' => true]);

    // ---- comments on public reviews (Dec 8 2026, Nick approved features_mock.png): signed in only, same automatic
    // moderation as notes; shown to everyone who can see the review; flags hide them like notes ----
    case 'rev_comment':
        $db->exec("CREATE TABLE IF NOT EXISTS rev_comments (id INTEGER PRIMARY KEY AUTOINCREMENT, rid INTEGER, author TEXT, acc TEXT, text TEXT, at INTEGER, state TEXT DEFAULT 'live', flags REAL DEFAULT 0)");
        if ($accId === '') out(['ok' => false, 'error' => 'Sign in to comment.']);
        $id = (int)($in['id'] ?? 0); $txt = trim(mb_substr((string)($in['text'] ?? ''), 0, 500)); if (!$id || $txt === '') out(['ok' => false, 'error' => 'Write a comment first.']);
        $a = $db->prepare("SELECT muted_until FROM authors WHERE author = ?"); $a->execute([$author]); if ((int)$a->fetchColumn() > $now) out(['ok' => false, 'error' => 'Comments are paused on this account for now.']);
        $n = $db->prepare("SELECT COUNT(*) FROM rev_comments WHERE author = ? AND at > CAST(? AS INTEGER)"); $n->execute([$author, $now - 86400]); if ($n->fetchColumn() >= 30) out(['ok' => false, 'error' => 'That is plenty of comments for today.']);
        $why = ''; $clean = rv_check_note($txt, $dir, $why); if ($clean === null) out(['ok' => false, 'error' => $why ?: 'That comment can\'t be posted.']);
        $db->prepare("INSERT INTO rev_comments (rid, author, acc, text, at) VALUES (?, ?, ?, ?, ?)")->execute([$id, $author, $accId, $clean, $now]);
        out(['ok' => true, 'id' => (string)$db->lastInsertId()]);
    case 'rev_comments':
        $db->exec("CREATE TABLE IF NOT EXISTS rev_comments (id INTEGER PRIMARY KEY AUTOINCREMENT, rid INTEGER, author TEXT, acc TEXT, text TEXT, at INTEGER, state TEXT DEFAULT 'live', flags REAL DEFAULT 0)");
        $id = (int)($in['id'] ?? 0); $q = $db->prepare("SELECT id, author, acc, text, at FROM rev_comments WHERE rid = ? AND state = 'live' ORDER BY at LIMIT 200"); $q->execute([$id]); $out = [];
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $c) { $pa = $c['acc'] !== '' ? rv_public_name($c['acc'], $dir) : null;
            $out[] = ['id' => (string)$c['id'], 'nick' => $pa['name'] ?? 'Viatrix driver', 'avatar' => $pa['avatar'] ?? '', 'text' => $c['text'], 'at' => +$c['at'], 'mine' => $c['author'] === $author]; }
        out(['ok' => true, 'comments' => $out]);
    case 'rev_comment_delete':
        $db->exec("CREATE TABLE IF NOT EXISTS rev_comments (id INTEGER PRIMARY KEY AUTOINCREMENT, rid INTEGER, author TEXT, acc TEXT, text TEXT, at INTEGER, state TEXT DEFAULT 'live', flags REAL DEFAULT 0)");
        $db->prepare("DELETE FROM rev_comments WHERE id = ? AND author = ?")->execute([(int)($in['id'] ?? 0), $author]); out(['ok' => true]);
    case 'rev_comment_flag':
        $db->exec("CREATE TABLE IF NOT EXISTS rev_comments (id INTEGER PRIMARY KEY AUTOINCREMENT, rid INTEGER, author TEXT, acc TEXT, text TEXT, at INTEGER, state TEXT DEFAULT 'live', flags REAL DEFAULT 0)");
        $id = (int)($in['id'] ?? 0); if (!$id || $author === '') out(['ok' => false]);
        try { $db->prepare("INSERT INTO rev_marks (rid, author, kind, at) VALUES (?, ?, 'cflag', ?)")->execute([-$id, $author, $now]); } catch (Exception $e) { out(['ok' => true]); }
        $db->prepare("UPDATE rev_comments SET flags = flags + 1, state = CASE WHEN flags + 1 >= 2 THEN 'hidden' ELSE state END WHERE id = ?")->execute([$id]); out(['ok' => true]);
    // ---- my public activity (Nick: "a separate section with logs of users engagement and comments anywhere that can be publicly viewed") ----
    case 'rev_activity':
        $db->exec("CREATE TABLE IF NOT EXISTS rev_comments (id INTEGER PRIMARY KEY AUTOINCREMENT, rid INTEGER, author TEXT, acc TEXT, text TEXT, at INTEGER, state TEXT DEFAULT 'live', flags REAL DEFAULT 0)");
        if ($author === '') out(['ok' => true, 'items' => []]); $items = [];
        $q = $db->prepare("SELECT id, place, name, up, note, at, state FROM reviews WHERE author = ? ORDER BY at DESC LIMIT 200"); $q->execute([$author]);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $items[] = ['kind' => 'review', 'id' => (string)$r['id'], 'place' => $r['place'], 'name' => $r['name'], 'text' => ($r['up'] ? 'Thumbs up' : 'Thumbs down') . ($r['note'] !== '' ? ': ' . $r['note'] : ''), 'at' => +$r['at'], 'state' => $r['state']];
        $q = $db->prepare("SELECT c.id, c.text, c.at, c.state, r.place, r.name FROM rev_comments c LEFT JOIN reviews r ON r.id = c.rid WHERE c.author = ? ORDER BY c.at DESC LIMIT 200"); $q->execute([$author]);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $items[] = ['kind' => 'comment', 'id' => (string)$r['id'], 'place' => $r['place'] ?? '', 'name' => $r['name'] ?? '', 'text' => $r['text'], 'at' => +$r['at'], 'state' => $r['state']];
        $q = $db->prepare("SELECT m.rid, m.at, r.place, r.name, r.note FROM rev_marks m LEFT JOIN reviews r ON r.id = m.rid WHERE m.author = ? AND m.kind = 'helpful' ORDER BY m.at DESC LIMIT 200"); $q->execute([$author]);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $items[] = ['kind' => 'like', 'id' => (string)$r['rid'], 'place' => $r['place'] ?? '', 'name' => $r['name'] ?? '', 'text' => 'Liked: ' . mb_substr((string)($r['note'] ?? ''), 0, 120), 'at' => +$r['at'], 'state' => 'live'];
        usort($items, fn($a, $b) => $b['at'] <=> $a['at']);
        out(['ok' => true, 'items' => array_slice($items, 0, 300)]);

    case 'rev_mine':
        if ($author === '') out(['reviews' => []]);
        $q = $db->prepare("SELECT id, place, name, up, tags, note, at, state FROM reviews WHERE author = ? ORDER BY at DESC LIMIT 200"); $q->execute([$author]);
        out(['reviews' => array_map(fn($r) => ['id' => (string)$r['id'], 'place' => $r['place'], 'name' => $r['name'], 'up' => (bool)$r['up'], 'note' => $r['note'], 'at' => +$r['at'], 'state' => $r['state']], $q->fetchAll(PDO::FETCH_ASSOC))]);
    }
    out(['ok' => false]);
}
