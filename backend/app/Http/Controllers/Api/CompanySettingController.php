<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanySettingController extends Controller
{
    public function show(): JsonResponse
    {
        $settings = CompanySetting::first();

        return response()->json([
            'settings' => $settings,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'business_id' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'currency' => ['required', 'string', 'size:3'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'quotation_prefix' => ['required', 'string', 'max:20'],
            'invoice_prefix' => ['required', 'string', 'max:20'],
        ]);

        $settings = CompanySetting::firstOrNew(['id' => 1]);
        $oldValues = $settings->exists ? $settings->toArray() : null;

        $settings->fill($validated);
        $settings->save();

        AuditLogger::log(
            action: 'company_settings.updated',
            userId: $request->user()->id,
            auditableType: CompanySetting::class,
            auditableId: $settings->id,
            oldValues: $oldValues,
            newValues: $settings->toArray(),
            request: $request
        );

        return response()->json([
            'settings' => $settings,
        ]);
    }
}
