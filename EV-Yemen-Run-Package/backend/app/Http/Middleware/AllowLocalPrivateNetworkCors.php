<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allow browser preflights from local development/LAN origins to reach the
 * local API. This is the additional header required by Chromium's Private
 * Network Access checks; normal CORS remains handled by Laravel's middleware.
 */
class AllowLocalPrivateNetworkCors
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            $request->is('api/*') &&
            strtolower((string) $request->header('Access-Control-Request-Private-Network')) === 'true' &&
            $this->isLocalOrigin((string) $request->header('Origin'))
        ) {
            $response->headers->set('Access-Control-Allow-Private-Network', 'true');
        }

        return $response;
    }

    private function isLocalOrigin(string $origin): bool
    {
        $parts = parse_url($origin);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local')) {
            return true;
        }

        $packed = @inet_pton($host);
        if ($packed === false) {
            return false;
        }

        if (strlen($packed) === 4) {
            $octets = array_values(unpack('C4', $packed));

            return $octets[0] === 10
                || $octets[0] === 127
                || ($octets[0] === 172 && $octets[1] >= 16 && $octets[1] <= 31)
                || ($octets[0] === 192 && $octets[1] === 168);
        }

        // IPv6 loopback and unique-local addresses.
        return $host === '::1' || (ord($packed[0]) & 0xfe) === 0xfc;
    }
}
