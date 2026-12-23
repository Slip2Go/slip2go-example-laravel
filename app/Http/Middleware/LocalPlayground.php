<?php
declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class LocalPlayground
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHttpHost();
        $local = in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
            && in_array($host, ['127.0.0.1:3395', 'localhost:3395'], true);
        if (!$local || ($request->isMethod('post') && (
            $request->header('Origin') !== 'http://' . $host || $request->header('X-Playground') !== '1'
        ))) {
            return response()->json(['error' => 'Local only'], 403);
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Content-Security-Policy',
            "default-src 'self'; object-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
        return $response;
    }
}
