<?php
// NORFIX licensing client — PHP SDK for the /api/client protocol.

final class NorfixException extends Exception
{
    public int $status;
    public function __construct(int $status, string $message)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

function norfix_hwid(): string
{
    return hash('sha256', php_uname() . ':' . get_current_user() . ':' . PHP_OS);
}

final class NorfixClient
{
    private string $baseUrl;
    private string $appName;
    private string $ownerId;
    private string $secret;
    private string $version;
    public string $hwid;
    public ?string $sessionUser = null;
    public ?string $sessionKey = null;

    public function __construct(string $baseUrl, string $appName, string $ownerId, string $secret, string $version = '1.0')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->appName = $appName;
        $this->ownerId = $ownerId;
        $this->secret = $secret;
        $this->version = $version;
        $this->hwid = norfix_hwid();
    }

    private function post(string $path, array $fields = []): array
    {
        $body = array_merge([
            'owner_id' => $this->ownerId,
            'secret' => $this->secret,
            'app_name' => $this->appName,
            'version' => $this->version,
            'hwid' => $this->hwid,
        ], array_filter($fields, fn($v) => $v !== null && $v !== ''));

        $ch = curl_init($this->baseUrl . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_TIMEOUT => 15,
        ]);
        $text = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($text === false) {
            throw new NorfixException(0, "Connection failed: $error");
        }
        $data = json_decode($text, true);
        if (!is_array($data)) {
            $data = [];
        }
        if ($status < 200 || $status >= 300) {
            $detail = $data['detail'] ?? "HTTP $status";
            throw new NorfixException($status, is_string($detail) ? $detail : json_encode($detail));
        }
        return $data;
    }

    public function handshake(): array
    {
        return $this->post('/api/client/handshake');
    }

    public function licenseLogin(string $licenseKey): array
    {
        $data = $this->post('/api/client/login', ['license_key' => $licenseKey]);
        $this->sessionKey = $licenseKey;
        $this->sessionUser = $data['user']['username'] ?? null;
        return $data;
    }

    public function login(string $username, string $password): array
    {
        $data = $this->post('/api/client/login', ['username' => $username, 'password' => $password]);
        $this->sessionUser = $username;
        return $data;
    }

    public function register(string $username, string $password, string $licenseKey = ''): array
    {
        return $this->post('/api/client/register', [
            'username' => $username,
            'password' => $password,
            'license_key' => $licenseKey,
        ]);
    }

    public function sessionCheck(): array
    {
        if (!$this->sessionUser && !$this->sessionKey) {
            throw new NorfixException(0, 'No active session - log in first.');
        }
        return $this->post('/api/client/session-check', [
            'username' => $this->sessionUser,
            'license_key' => $this->sessionKey,
        ]);
    }

    public function log(string $message): array
    {
        return $this->post('/api/client/log', [
            'message' => $message,
            'username' => $this->sessionUser,
            'license_key' => $this->sessionKey,
        ]);
    }

    public function tamperAlert(string $tool, string $details = ''): array
    {
        return $this->post('/api/client/tamper-alert', [
            'threat_tool' => $tool,
            'details' => $details,
            'username_or_key' => $this->sessionUser ?? $this->sessionKey,
        ]);
    }
}
