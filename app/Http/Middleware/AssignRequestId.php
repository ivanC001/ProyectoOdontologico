<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Correlation identifier and audit context for each request.
 *
 * The id is added to Laravel's Context (so it is attached to every log entry
 * written during the request) and returned in the X-Request-Id header, which
 * lets support staff match a user-reported error with the technical logs.
 * Incoming ids are not trusted: a new one is always generated.
 */
class AssignRequestId
{
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = (string) Str::uuid();

        Context::add('request_id', $requestId);

        // Hidden: available to the audit log (RecordAuditEvent) but never
        // written to the technical logs. Behind a proxy, configure trusted
        // proxies so ip() is the client's address.
        Context::addHidden('ip', $request->ip());
        Context::addHidden('user_agent', $request->userAgent());

        $response = $next($request);

        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }
}
