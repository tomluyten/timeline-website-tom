<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

$FILE = dirname(__DIR__) . '/resources.json';
$msg = ''; $err = '';
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function load($f) { $d = is_file($f) ? json_decode((string)file_get_contents($f), true) : []; return is_array($d) ? $d : []; }
function save($f, $d) {
  if (is_file($f)) @copy($f, $f . '.bak');
  $tmp = $f . '.tmp';
  if (file_put_contents($tmp, json_encode(array_values($d), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX) === false) return false;
  return rename($tmp, $f);
}
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$ok = !empty($_SESSION['ok']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $a = $_POST['a'] ?? '';
  if ($a === 'login') {
    if (ADD_PASSWORD === '') { $err = 'Set a password in add/config.php first.'; }
    elseif (hash_equals(ADD_PASSWORD, (string)($_POST['pw'] ?? ''))) { session_regenerate_id(true); $_SESSION['ok'] = true; $ok = true; }
    else { sleep(2); $err = 'Wrong password.'; }
  } elseif ($a === 'logout') { $_SESSION = []; session_destroy(); header('Location: ./'); exit; }
  elseif ($ok && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
    $d = load($FILE);
    if ($a === 'add') {
      $t = trim((string)($_POST['t'] ?? '')); $u = trim((string)($_POST['u'] ?? ''));
      $k = in_array($_POST['k'] ?? '', ['link', 'video', 'note'], true) ? $_POST['k'] : 'link';
      $c = array_map('strval', (array)($_POST['c'] ?? []));
      foreach (explode(',', (string)($_POST['cn'] ?? '')) as $x) { $x = strtolower(trim($x)); if ($x !== '') $c[] = $x; }
      $c = array_values(array_unique(array_filter(array_map(fn($x) => strtolower(trim($x)), $c))));
      $g = array_values(array_filter(array_map('trim', explode(',', (string)($_POST['g'] ?? '')))));
      $dt = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['d'] ?? '')) ? $_POST['d'] : date('Y-m-d');
      if ($t === '' || !preg_match('#^https?://#i', $u) || !filter_var($u, FILTER_VALIDATE_URL)) $err = 'Name and a valid http(s) URL are required.';
      elseif (in_array($u, array_column($d, 'u'), true)) $err = 'This URL is already in the list.';
      else {
        $d[] = ['t' => $t, 'u' => $u, 'c' => $c ?: ['other'], 'g' => $g, 'k' => $k, 'd' => $dt];
        $msg = save($FILE, $d) ? 'Added: ' . $t : ''; if (!$msg) $err = 'Could not write resources.json (check file permissions).';
      }
    } elseif ($a === 'del') {
      $u = (string)($_POST['u'] ?? ''); $n = count($d);
      $d = array_values(array_filter($d, fn($x) => ($x['u'] ?? '') !== $u));
      if (count($d) < $n) { $msg = save($FILE, $d) ? 'Removed.' : ''; if (!$msg) $err = 'Could not write resources.json.'; }
    }
  } elseif ($ok) { $err = 'Session expired, try again.'; }
}
$d = load($FILE);
$cats = []; foreach ($d as $x) foreach (($x['c'] ?? []) as $c) $cats[$c] = ($cats[$c] ?? 0) + 1; ksort($cats);
$recent = $d; usort($recent, fn($a, $b) => strcmp($b['d'] ?? '', $a['d'] ?? '')); $recent = array_slice($recent, 0, 15);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Add resource</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500;600&display=swap">
<style>
:root{--bg:#e8e5de;--fg:#161616;--mid:#5f5d58}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--fg);font:500 13px/1.35 "Inter Tight",Helvetica,Arial,sans-serif;padding:32px 24px 80px}
.w{max-width:760px;margin:0 auto}h1{font:600 clamp(40px,8vw,84px)/.85 "Inter Tight",sans-serif;letter-spacing:-.055em;margin:0 0 28px}
label{display:block;font-weight:600;text-transform:uppercase;font-size:11px;margin:18px 0 6px}
input[type=text],input[type=url],input[type=password],input[type=date],select{width:100%;font:600 14px/1 inherit;font-family:inherit;color:var(--fg);background:var(--bg);border:1px solid var(--fg);border-radius:0;padding:10px}
.cats{display:flex;flex-wrap:wrap;gap:6px}.cats label{margin:0;display:inline-flex;align-items:center;gap:5px;border:1px solid var(--fg);padding:6px 8px;cursor:pointer}
.cats input{margin:0}.cats label:has(input:checked){background:var(--fg);color:var(--bg)}
button{font:600 11px/1 inherit;font-family:inherit;text-transform:uppercase;background:var(--fg);color:var(--bg);border:1px solid var(--fg);border-radius:0;padding:10px 14px;cursor:pointer;margin-top:22px}
button:hover{background:var(--bg);color:var(--fg)}.sm{margin:0;padding:5px 8px;background:var(--bg);color:var(--fg)}.sm:hover{background:var(--fg);color:var(--bg)}
.m{padding:10px;border:1px solid var(--fg);margin:0 0 18px;font-weight:600}.er{background:var(--fg);color:var(--bg)}
ol{list-style:none;padding:0;margin:40px 0 0;border-top:1px solid var(--fg)}li{display:flex;gap:12px;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid rgba(0,0,0,.2)}
li span{color:var(--mid)}h2{font-size:11px;text-transform:uppercase;margin:44px 0 0}.top{display:flex;justify-content:space-between;align-items:start}a{color:inherit}
</style></head><body><div class="w">
<div class="top"><h1>Add<br>resource.</h1><?php if ($ok): ?><form method="post"><input type="hidden" name="a" value="logout"><button class="sm">Log out</button></form><?php endif; ?></div>
<?php if ($msg): ?><p class="m"><?= e($msg) ?> · <a href="../#resources">view resources</a></p><?php endif; ?>
<?php if ($err): ?><p class="m er"><?= e($err) ?></p><?php endif; ?>
<?php if (!$ok): ?>
<form method="post"><input type="hidden" name="a" value="login"><label for="pw">Password</label><input type="password" id="pw" name="pw" autofocus autocomplete="current-password"><button>Log in</button></form>
<?php else: ?>
<form method="post"><input type="hidden" name="a" value="add"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<label for="t">Name</label><input type="text" id="t" name="t" required>
<label for="u">URL</label><input type="url" id="u" name="u" required placeholder="https://">
<label for="k">Type</label><select id="k" name="k"><option>link</option><option>video</option><option>note</option></select>
<label>Category</label><div class="cats"><?php foreach ($cats as $c => $n): ?><label><input type="checkbox" name="c[]" value="<?= e($c) ?>"><?= e($c) ?></label><?php endforeach; ?></div>
<label for="cn">New category (optional, comma separated)</label><input type="text" id="cn" name="cn">
<label for="g">Tags (comma separated)</label><input type="text" id="g" name="g" placeholder="generative, processing">
<label for="d">Date</label><input type="date" id="d" name="d" value="<?= date('Y-m-d') ?>">
<button>Add resource</button></form>
<h2><?= count($d) ?> resources · latest</h2><ol>
<?php foreach ($recent as $x): ?><li><div><a href="<?= e($x['u']) ?>" target="_blank" rel="noopener"><?= e($x['t']) ?></a> <span><?= e($x['d'] ?? '') ?> · <?= e(implode(', ', $x['c'] ?? [])) ?></span></div>
<form method="post" onsubmit="return confirm('Remove this resource?')"><input type="hidden" name="a" value="del"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="u" value="<?= e($x['u']) ?>"><button class="sm">Remove</button></form></li>
<?php endforeach; ?></ol>
<?php endif; ?>
</div></body></html>
