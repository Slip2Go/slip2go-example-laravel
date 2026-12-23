<?php
declare(strict_types=1);

namespace Slip2Go;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use JsonException;
use RuntimeException;

require_once __DIR__ . '/Request.php';

const CONNECT = 'https://connect.slip2go.com';

function settings(array $env): array
{
    $origin = rtrim(trim($env['SLIP2GO_API_URL'] ?? ''), '/');
    check($origin === '' || preg_match('#^https://[a-z0-9-]+(?:\.[a-z0-9-]+)*\.slip2go\.com$#D', $origin),
        'ตรวจสอบ SLIP2GO_API_URL ใน .env');
    return [
        'origin' => $origin,
        'rest' => trim($env['SLIP2GO_REST_KEY'] ?? '') !== '',
        'queue' => trim($env['SLIP2GO_QUEUE_KEY'] ?? '') !== '',
    ];
}

// Laravel builds the multipart boundary and applies the bearer token on the server.
function httpRequest(string $url, string $key, array $spec): array
{
    $http = Http::withToken($key)->acceptJson()->withoutRedirecting()->connectTimeout(10)->timeout(45);
    try {
        if (isset($spec['file'])) {
            $file = $spec['file'];
            $http->attach('file', $file['bytes'], $file['name'], ['Content-Type' => $file['type']]);
            $response = $http->post($url, isset($spec['payload']) ? ['payload' => $spec['payload']] : []);
        } elseif ($spec['method'] === 'GET') {
            $response = $http->get($url);
        } else {
            $response = $http->post($url, $spec['json']);
        }
    } catch (ConnectionException) {
        throw new RuntimeException('เชื่อมต่อไม่ได้หรือหมดเวลา กรุณาตรวจสอบประวัติก่อนส่งซ้ำ');
    }
    return ['http' => $response->status(), 'raw' => $response->body()];
}

function sendLive(array $spec, array $form, array $env, ?callable $transport = null): array
{
    check($spec['mode'] === 'live', 'ต้องเลือกโหมด Live');
    $allowed = settings($env)['origin'] ?: CONNECT;
    $origin = rtrim(field($form, 'origin'), '/');
    check($origin === $allowed, 'ใช้ URL ของ Slip2Go Connect ที่กำหนดไว้ โดยไม่เติม /api ต่อท้าย');
    $keyName = $spec['api']['id'] === 'queue' ? 'SLIP2GO_QUEUE_KEY' : 'SLIP2GO_REST_KEY';
    $input = $form['key'] ?? '';
    check(is_string($input), 'ตรวจสอบ Secret Key');
    $key = trim($input) !== '' ? trim($input) : trim($env[$keyName] ?? '');
    check((bool) preg_match('/^[!-~]+$/D', $key), 'ใส่ Secret Key ให้ตรงกับ API โดยไม่เติม Bearer');

    $transport ??= __NAMESPACE__ . '\httpRequest';
    $result = $transport($origin . $spec['path'], $key, $spec);
    $http = $result['http'];
    try {
        $response = json_decode($result['raw'], flags: JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
    } catch (JsonException) {
        return ['http' => $http, 'error' => 'Slip2Go ส่งคำตอบที่อ่านเป็น JSON ไม่ได้'];
    }
    return ['http' => $http, 'response' => $response];
}
