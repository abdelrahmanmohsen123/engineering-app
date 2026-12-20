<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        /** @var TenantContext $ctx */
        $ctx = app(TenantContext::class);
        $ctx->reset();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Account is deactivated.'], 403);
        }

        if ($user->role === 'super_admin') {
            $ctx->bypass(true);
            return $next($request);
        }

        if (! $user->company_id) {
            return response()->json(['message' => 'User is not assigned to a company.'], 403);
        }

        $company = $user->company;
        if (! $company || ! $company->is_active) {
            return response()->json(['message' => 'Company subscription is inactive.'], 403);
        }

        // Security: Always derive tenant from authenticated user, never from client input
        $ctx->setCompanyId((int) $user->company_id);

        return $next($request);
    }
}
