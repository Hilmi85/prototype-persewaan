<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceCanonicalUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.enforce_canonical_url')) {
            return $next($request);
        }

        $canonicalUrl = rtrim((string) config('app.url'), '/');
        $canonical = parse_url($canonicalUrl);

        if (! is_array($canonical) || empty($canonical['scheme']) || empty($canonical['host'])) {
            return $next($request);
        }

        $canonicalScheme = strtolower((string) $canonical['scheme']);
        $canonicalHost = strtolower((string) $canonical['host']);
        $canonicalPort = (int) ($canonical['port'] ?? ($canonicalScheme === 'https' ? 443 : 80));

        $usesCanonicalOrigin = strtolower($request->getScheme()) === $canonicalScheme
            && strtolower($request->getHost()) === $canonicalHost
            && $request->getPort() === $canonicalPort;

        if ($usesCanonicalOrigin) {
            return $next($request);
        }

        $targetUrl = $canonicalUrl.$request->getRequestUri();

        if ($request->isMethodSafe()) {
            return redirect()
                ->away($targetUrl)
                ->withHeaders([
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                ]);
        }

        $message = 'Alamat website berubah. Muat ulang halaman melalui alamat resmi sebelum mengulangi tindakan.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'code' => 'canonical_url_mismatch',
                'canonical_url' => $targetUrl,
            ], 409);
        }

        return response()
            ->view('errors.canonical-url', [
                'canonicalUrl' => $canonicalUrl,
                'message' => $message,
            ], 409)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
