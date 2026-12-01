<?php

namespace App\Http\Controllers;

use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;

class CompanyContextController extends Controller
{
    public function show(TenantContext $tenantContext): JsonResponse
    {
        $company = $tenantContext->requireCompany();

        return response()->json([
            'company' => [
                'id' => $company->id,
                'company_code' => $company->company_code,
                'name' => $company->name,
                'legal_name' => $company->legal_name,
                'trading_name' => $company->trading_name,
                'country_code' => $company->country_code,
                'timezone' => $company->timezone,
                'default_currency' => $company->default_currency,
                'status' => $company->status,
            ],
        ]);
    }
}