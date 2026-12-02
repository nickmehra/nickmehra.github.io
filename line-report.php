<?php
// BlackSheep Nav: report a funny line (Dec 1 2026). No account needed: the email is confirmed with a one-time
// "BlackSheep Nav report code"; a signed-in app sends its Bearer token instead. Reports are emailed to the owner.
//   POST {action:"report_code", email, pow}           -> {ok}
//   POST {action:"report_verify", email, code}        -> {token}
//   POST {action:"line_report", email, token?, phrase, set, comment}  (token, or Authorization: Bearer) -> {ok}
function bs_report_token($email) { return hash_hmac('sha256', 'line-report|' . strtolower($email), bs_secret()); }

function bs_report_code_send($email) {
  bs_codes_gc();
  $code = (string)random_int(100000, 999999);
  bs_jwrite(bs_code_file($email), ['h' => hash_hmac('sha256', $code, bs_secret() . '|code|' . $email), 'exp' => time() + BS_CODE_TTL, 'tries' => 0]);
  $inner = '<p>Your BlackSheep Nav report code is:</p><p style="font:600 34px/1.2 Georgia,serif;letter-spacing:.3em;margin:18px 0">' . $code . '</p>'
    . '<p>Enter it in the app to send your report about a funny line. It works once and expires in 15 minutes.</p>'
    . '<p>If you didn\'t ask for it, you can ignore this email.</p>';
  return bs_mail($email, "Your BlackSheep Nav report code: $code", bs_email_shell('Report code', $inner), "Your BlackSheep Nav report code is $code. It expires in 15 minutes.\n");
}

function bs_report_api($act, $in) {
  $email = strtolower(bs_clean($in['email'] ?? '', 120));
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) bs_json(['error' => 'Please enter a valid email address.'], 422);
  if ($act === 'report_code') {
    if (!bs_pow_ok($in['pow'] ?? null)) bs_json(['error' => 'Please try again.'], 422);
    if (!bs_rate_ok('codes', 60, 3600)) bs_json(['error' => 'Too many codes requested right now.'], 429);
    if (is_file(bs_code_file($email)) && filemtime(bs_code_file($email)) > time() - 45) bs_json(['error' => 'A code was just sent. Please wait a minute.'], 429);
    if (!bs_report_code_send($email)) bs_json(['error' => 'We could not send the code.'], 500);
    bs_json(['ok' => true]);
  }
  if ($act === 'report_verify') {
    $r = bs_code_check($email, $in['code'] ?? '');
    if ($r !== 'ok') bs_json(['error' => ['wrong' => 'That code doesn\'t match.', 'expired' => 'That code has expired.', 'locked' => 'Too many tries. Request a new code.'][$r]], 422);
    bs_json(['ok' => true, 'token' => bs_report_token($email)]);
  }
  // line_report: a confirmed email (token), or a signed-in account whose email matches
  $ok = hash_equals(bs_report_token($email), (string)($in['token'] ?? ''));
  if (!$ok) { [$a, $k] = bs_dev_auth(); $ok = $a && strtolower($a['email'] ?? '') === $email; }
  if (!$ok) bs_json(['error' => 'Please confirm your email again.'], 401);
  if (!bs_rate_ok('line-report', 30, 3600)) bs_json(['error' => 'Too many reports right now. Please try again later.'], 429);
  $phrase = bs_clean($in['phrase'] ?? '', 400); $set = bs_clean($in['set'] ?? '', 40); $comment = bs_clean($in['comment'] ?? '', 2000);
  if ($phrase === '' && $comment === '') bs_json(['error' => 'Please choose a line or write a comment.'], 422);
  $inner = '<p>Someone reported a funny line in BlackSheep Nav.</p>'
    . ($phrase !== '' ? '<p><b>Line:</b><br>' . htmlspecialchars($phrase) . '</p>' : '')
    . ($set !== '' ? '<p><b>Set:</b> ' . htmlspecialchars($set) . '</p>' : '')
    . ($comment !== '' ? '<p><b>Comment:</b><br>' . nl2br(htmlspecialchars($comment)) . '</p>' : '')
    . '<p><b>From:</b> ' . htmlspecialchars($email) . '</p>';
  if (!bs_mail(BS_OWNER_EMAIL, 'Funny line reported', bs_email_shell('Funny line reported', $inner), "Line: $phrase\nSet: $set\nComment: $comment\nFrom: $email\n"))
    bs_json(['error' => 'We could not send your report.'], 500);
  bs_json(['ok' => true]);
}
