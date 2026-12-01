<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveCompanyTenant
{
    public function __construct(
        private readonly TenantContext $tenantContext
    ) {
    }

    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        if ($user === null) {
            return new JsonResponse([
                'message' => 'Authentication is required.',
            ], 401);
        }

        if (!$user->isCompanyAccount()) {
            return new JsonResponse([
                'message' => 'Platform accounts cannot access company HR routes through ordinary tenant access.',
            ], 403);
        }

        $company = $user->company;

        if ($company === null) {
            return new JsonResponse([
                'message' => 'The company associated with this account could not be found.',
            ], 403);
        }

        if (!in_array($company->status, [
            Company::STATUS_ONBOARDING,
            Company::STATUS_ACTIVE,
        ], true)) {
            return new JsonResponse([
                'message' => 'This company account is not currently permitted to access HR services.',
            ], 403);
        }

        $this->tenantContext->setCompany($company);

        try {
            return $next($request);
        } finally {
            $this->tenantContext->clear();
        }
    }
}