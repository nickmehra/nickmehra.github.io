<?php
// BlackSheep Nav: the route of a shared (Follow me) trip, with a pin every kilometre up to the checkered flag.
// Linked from the trip summary PDF, its email and the friends' alerts. Available for 7 days after the trip ends.
require_once __DIR__ . '/bs-lib.php';
require_once __DIR__ . '/follow.php';
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
date_default_timezone_set('America/Toronto');
$mid = preg_replace('~[^A-Za-z0-9]~', '', (string)($_GET['m'] ?? ''));
$ref = $mid !== '' ? bs_jread(fl_dir('maps') . "/$mid.json") : null;
$t = $ref ? bs_jread(fl_trip_file($ref['owner'])) : null;
if ($t && ($t['id'] ?? '') !== ($ref['trip'] ?? '')) $t = null;
$pins = $t ? array_map(fn($p) => [(float)$p[0], (float)$p[1], (int)$p[2], date('g:i A', (int)$p[3])], $t['pins'] ?? []) : [];
$end = ($t && !empty($t['live'])) ? [(float)$t['live']['lat'], (float)$t['live']['lon']] : null;
$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Shared trip route | BlackSheep Nav</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
html,body{margin:0;height:100%;background:#0A0B0D;color:#EDEBE5;font:17px/1.5 Arial,sans-serif}
.top{padding:14px 18px;background:#121419;border-bottom:1px solid #22252c}.k{font:600 12px/1 Arial;letter-spacing:.28em;text-transform:uppercase;color:#B3121B}
h1{font:normal 24px/1.25 Georgia,serif;margin:6px 0 2px}.m{color:#9aa0aa;font-size:14px}#map{position:absolute;top:96px;left:0;right:0;bottom:0}
.none{padding:40px 22px;max-width:620px;margin:auto}
</style></head><body>
<?php if (!$t): ?>
<div class="none"><div class="k">BlackSheep Nav</div><h1>This route is no longer available</h1><p>Shared trip routes are kept for 7 days after the trip ends.</p></div>
<?php else: ?>
<div class="top"><div class="k">BlackSheep Nav: Follow me</div>
<h1><?= $e(($t['dest'] ?? '') !== '' ? 'Trip to ' . $t['dest'] : 'Shared trip') ?></h1>
<div class="m"><?= count($pins) ?> pins, one every kilometre<?= !empty($t['ended']) ? ($t['arrived'] ? ', arrived ' : ', ended ') . $e(date('M j, g:i A', (int)$t['ended'])) : ', still being shared' ?></div></div>
<div id="map"></div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
{const pins=<?= json_encode($pins) ?>, end=<?= json_encode($end) ?>, done=<?= json_encode(!empty($t['ended'])) ?>;
const map=L.map('map');L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap contributors'}).addTo(map);
const pts=pins.map(p=>[p[0],p[1]]);if(end)pts.push(end);
if(pts.length>1)L.polyline(pts,{color:'#E0283A',weight:5,opacity:.85}).addTo(map);
pins.forEach(p=>L.circleMarker([p[0],p[1]],{radius:6,color:'#fff',weight:2,fillColor:'#E0283A',fillOpacity:1}).bindTooltip(p[2]+' km, '+p[3]).addTo(map));
if(end)L.marker(end,{icon:L.divIcon({html:done?'🏁':'🚗',className:'',iconSize:[28,28]})}).addTo(map);
if(pts.length)map.fitBounds(L.latLngBounds(pts).pad(.2));else map.setView([43.9,-78.86],11);}
</script>
<?php endif; ?>
</body></html>
