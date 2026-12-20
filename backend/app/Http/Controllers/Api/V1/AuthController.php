<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request, AuditLogService $audit): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'بيانات الدخول غير صحيحة.'], 422);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'هذا الحساب موقوف حاليًا.'], 403);
        }

        $token = $user->createToken('buildflow-erp')->plainTextToken;
        $user->load('company', 'branch');

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'phone' => $user->phone,
                'locale' => $user->locale,
                'company_id' => $user->company_id,
                'branch_id' => $user->branch_id,
                'customer_id' => $user->customer_id,
                'permissions' => $user->resolvedPermissions(),
            ],
            'company' => $user->company,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('company', 'branch');

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'phone' => $user->phone,
                'locale' => $user->locale,
                'company_id' => $user->company_id,
                'branch_id' => $user->branch_id,
                'customer_id' => $user->customer_id,
                'permissions' => $user->resolvedPermissions(),
            ],
            'company' => $user->company,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'تم تسجيل الخروج بنجاح.']);
    }

    public function updateCompanySettings(Request $request, AuditLogService $audit): JsonResponse
    {
        $company = Company::findOrFail($request->user()->company_id);
        $old = $company->toArray();

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:255'],
            'logo_url' => ['sometimes', 'nullable', 'string'],
            'primary_color' => ['sometimes', 'string', 'max:20'],
            'secondary_color' => ['sometimes', 'string', 'max:20'],
            'accent_color' => ['sometimes', 'string', 'max:20'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'whatsapp' => ['sometimes', 'nullable', 'string', 'max:30'],
            'email' => ['sometimes', 'nullable', 'email'],
            'address' => ['sometimes', 'nullable', 'string'],
            'tax_number' => ['sometimes', 'nullable', 'string', 'max:50'],
            'currency' => ['sometimes', 'string', 'max:10'],
            'tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'invoice_prefix' => ['sometimes', 'string', 'max:20'],
            'invoice_footer' => ['sometimes', 'nullable', 'string'],
            'cms_settings' => ['sometimes', 'nullable', 'array'],
        ]);

        $company->update($validated);
        $audit->log('company.settings.updated', $company, $old, $company->fresh()->toArray());

        return response()->json(['company' => $company->fresh()]);
    }

    public function users(Request $request): JsonResponse
    {
        $users = User::where('company_id', $request->user()->company_id)
            ->with('branch')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $users]);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $logs = AuditLog::with('user:id,name,role')
            ->latest()
            ->limit(100)
            ->get();

        return response()->json(['data' => $logs]);
    }
}
