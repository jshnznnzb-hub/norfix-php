# norfix-php

PHP SDK for the NORFIX licensing API (`/api/client/*`). Requires the `curl`
extension — no composer packages.

## Layout

- `norfix.php` — the SDK (`NorfixClient`, `NorfixException`, `norfix_hwid`)
- `index.php` — web demo UI served by PHP's built-in server

## Run the demo

1. Edit `index.php`: set `BASE_URL`, `APP_NAME`, `OWNER_ID`, `SECRET`.
2. `php -S 127.0.0.1:8787` in this folder, open `http://127.0.0.1:8787`.
3. **Handshake**, then **License login** (or **Register** + **User login**),
   then **Session check**.

## Use the SDK

```php
require 'norfix.php';

$client = new NorfixClient('https://your-domain', 'MyApp', 'OWNER_ID', 'SECRET', '1.0');
$client->handshake();
$client->licenseLogin('NRFX-XXXX-XXXX-XXXX');
$client->sessionCheck();   // renew every heartbeat_seconds
```

Failures throw `NorfixException` with `->status` (HTTP code, 0 = connection
problem) and the server's `detail` as the message. `sessionUser`/`sessionKey`
are plain publics — persist them in `$_SESSION` between requests like the demo.
