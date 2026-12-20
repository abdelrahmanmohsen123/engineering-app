<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Treasury;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SuperAdminController extends Controller
{
    public function companies(): JsonResponse
    {
        $companies = Company::withCount(['users', 'projects', 'branches'])
            ->latest()
            ->get();

        return response()->json(['data' => $companies]);
    }

    public function storeCompany(Request $request, AccountingService $accounting): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:100', 'unique:companies,slug'],
            'plan' => ['required', 'in:basic,professional,premium,enterprise'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'unique:users,email'],
            'owner_password' => ['required', 'string', 'min:8'],
        ]);

        $company = DB::transaction(function () use ($validated, $accounting) {
            $company = Company::create([
                'name' => $validated['name'],
                'name_en' => $validated['name_en'] ?? $validated['name'],
                'slug' => $validated['slug'] ?? Str::slug($validated['name_en'] ?? $validated['name']) . '-' . rand(100, 999),
                'plan' => $validated['plan'],
                'is_active' => true,
            ]);

            $branch = Branch::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'name' => 'الفرع الرئيسي',
                'code' => 'HQ',
                'is_active' => true,
            ]);

            $accounting->seedDefaultChartOfAccounts($company);
            $cashAcc = $accounting->accountByCode($company->id, '1010');

            Treasury::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'name' => 'الخزينة الرئيسية',
                'type' => 'cash',
                'account_id' => $cashAcc->id,
                'opening_balance' => 0,
                'current_balance' => 0,
            ]);

            User::create([
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'name' => $validated['owner_name'],
                'email' => $validated['owner_email'],
                'password' => $validated['owner_password'],
                'role' => 'company_owner',
                'is_active' => true,
            ]);

            return $company;
        });

        return response()->json(['data' => $company], 201);
    }

    public function updateCompany(Request $request, Company $company): JsonResponse
    {
        $validated = $request->validate([
            'plan' => ['sometimes', 'in:basic,professional,premium,enterprise'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $company->update($validated);

        return response()->json(['data' => $company->fresh()]);
    }
}
