<?php
// NORFIX demo app — web UI: license login, user login, register, session check.
// Run: php -S 127.0.0.1:8787   then open http://127.0.0.1:8787

session_start();
require __DIR__ . '/norfix.php';

// --- fill these in from your NORFIX dashboard (Apps -> your app) -------------
const BASE_URL = 'http://127.0.0.1:8090';
const APP_NAME = 'DemoApp';
const OWNER_ID = 'YOUR_OWNER_ID';
const SECRET   = 'YOUR_APP_SECRET';
const VERSION  = '1.0';
// ----------------------------------------------------------------------------

$client = new NorfixClient(BASE_URL, APP_NAME, OWNER_ID, SECRET, VERSION);
// keep the session across requests so Session check works
$client->sessionUser = $_SESSION['nf_user'] ?? null;
$client->sessionKey  = $_SESSION['nf_key'] ?? null;

$lines = $_SESSION['nf_log'] ?? [];
$lines[] = 'HWID: ' . $client->hwid;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $license = trim($_POST['license_key'] ?? '');
    $user = trim($_POST['username'] ?? '');
    $pass = (string)($_POST['password'] ?? '');
    try {
        $data = match ($action) {
            'handshake' => $client->handshake(),
            'license' => $client->licenseLogin($license),
            'login' => $client->login($user, $pass),
            'register' => $client->register($user, $pass, $license),
            'check' => $client->sessionCheck(),
            default => throw new NorfixException(0, 'Unknown action'),
        };
        $lines[] = '[ok] ' . ($data['message'] ?? json_encode($data));
    } catch (NorfixException $e) {
        $lines[] = '[' . ($e->status ? "HTTP {$e->status}" : 'error') . '] ' . $e->getMessage();
    }
    $_SESSION['nf_user'] = $client->sessionUser;
    $_SESSION['nf_key'] = $client->sessionKey;
    $_SESSION['nf_log'] = $lines;
    header('Location: /');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>NORFIX - License Demo</title>
<style>
  body { font: 14px/1.5 system-ui, sans-serif; background: #0d1117; color: #e6edf3; max-width: 620px; margin: 40px auto; padding: 0 16px; }
  label { display: block; margin: 10px 0 4px; color: #9da7b3; }
  input { width: 100%; padding: 8px 10px; border: 1px solid #30363d; border-radius: 6px; background: #161b22; color: inherit; box-sizing: border-box; }
  button { margin: 14px 6px 0 0; padding: 8px 14px; border: 1px solid #30363d; border-radius: 6px; background: #21262d; color: inherit; cursor: pointer; }
  button:hover { background: #2d333b; }
  pre { background: #161b22; border: 1px solid #30363d; border-radius: 6px; padding: 12px; white-space: pre-wrap; min-height: 120px; }
</style>
</head>
<body>
<h1>NORFIX &mdash; License Demo</h1>
<form method="post">
  <label>License key <input name="license_key" autocomplete="off"></label>
  <label>Username <input name="username" autocomplete="off"></label>
  <label>Password <input name="password" type="password"></label>
  <button name="action" value="handshake">Handshake</button>
  <button name="action" value="license">License login</button>
  <button name="action" value="login">User login</button>
  <button name="action" value="register">Register</button>
  <button name="action" value="check">Session check</button>
</form>
<h2>Log</h2>
<pre><?= htmlspecialchars(implode("\n", array_slice($lines, -200))) ?></pre>
</body>
</html>
