<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogEmailVerificationRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->is('verify-email/*/*')) {
            Log::info('Email verification request diagnostics', [
                'scheme' => $request->getScheme(),
                'host' => $request->getHttpHost(),
                'forwarded_proto' => $request->header('X-Forwarded-Proto'),
                'forwarded_host' => $request->header('X-Forwarded-Host'),
                'remote_addr' => $request->server('REMOTE_ADDR'),
            ]);
        }

        return $next($request);
    }
}
