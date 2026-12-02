<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuthenticateTenantToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->bearerToken();
        $secret = config('tenant_auth.secret');

        if (!$header || !$secret) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        try {
            $claims = JWT::decode($header, new Key($secret, 'HS256'));

            if (($claims->iss ?? null) !== config('tenant_auth.issuer')
                || ($claims->aud ?? null) !== config('tenant_auth.audience')) {
                return response()->json(['message' => 'Invalid token context.'], 401);
            }

            $user = User::with(['tenant', 'role'])->find($claims->sub ?? null);

            if (!$user || $user->status !== 'active'
                || !$user->tenant || $user->tenant->status !== 'active'
                || !$user->role
                || (string) $user->tenant_id !== (string) ($claims->tenant_id ?? '')
                || (string) $user->role->name !== (string) ($claims->role ?? '')) {
                return response()->json(['message' => 'Token is no longer valid.'], 401);
            }

            $request->attributes->set('auth_user', $user);
            $request->attributes->set('tenant_id', (int) $user->tenant_id);
            $request->attributes->set('role', $user->role->name);
        } catch (Throwable $exception) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return $next($request);
    }
}
