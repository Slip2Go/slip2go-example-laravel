<?php
declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use function Slip2Go\{buildRequest, catalog, sendLive};
use const Slip2Go\CONNECT;

require_once __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function verify(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException("Failed: $label");
    }
}

Http::preventStrayRequests();
Http::fake(fn(Request $request) => Http::response(['code' => '401001', 'extra' => 'retained'], 401));
$env = ['SLIP2GO_REST_KEY' => 'fixture-rest', 'SLIP2GO_QUEUE_KEY' => 'fixture-queue'];
foreach (catalog()['endpoints'] as $i => $api) {
    $id = $api['id'];
    $form = [
        'mode' => 'live', 'origin' => CONNECT, 'endpoint' => $id,
        'rule' => 'amount', 'operator' => 'eq', 'qrCode' => 'TEST-QR',
        'imageUrl' => 'https://example.invalid/local.png', 'imageBase64' => 'aW1hZ2U=',
    ] + catalog()['demo'];
    $spec = buildRequest($form, "\x89PNG\r\n\x1a\n");
    $result = sendLive($spec, $form, $env);
    verify($result['http'] === 401 && $result['response']->extra === 'retained', "$id upstream response");
    $request = Http::recorded()[$i][0];
    $secret = $id === 'queue' ? 'fixture-queue' : 'fixture-rest';
    verify($request->hasHeader('Authorization', "Bearer $secret"), "$id auth");
    verify($request->method() === $api['method'], "$id method");
    verify($request->url() === CONNECT . $spec['path'], "$id path");
    if ($api['method'] === 'GET') {
        verify($request->body() === '', "$id empty GET");
    } elseif (isset($spec['file'])) {
        verify($request->isMultipart(), "$id multipart");
        verify(str_contains($request->body(), 'name="file"') && str_contains($request->body(), "PNG\r\n"), "$id file");
        verify(str_contains($request->body(), 'name="payload"') &&
            str_contains($request->body(), '{"checkAmount":{"type":"eq","amount":"199.00"}}'), "$id conditions");
    } else {
        verify($request->isJson() && $request->data() === $spec['json'], "$id JSON");
    }
}
verify(Http::recorded()->count() === 11, 'one request per endpoint');
echo "PASS Laravel HTTP client with fake responses for all 11 endpoints\n";
