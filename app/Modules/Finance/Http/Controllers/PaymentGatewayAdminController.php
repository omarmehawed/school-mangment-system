<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Finance\Adapters\ConfigurableOnlineGatewayAdapter;
use App\Modules\Finance\Models\PaymentAttempt;
use App\Modules\Finance\Models\PaymentEvent;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Models\PaymentGatewayCategoryRoute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class PaymentGatewayAdminController extends Controller
{
    public function updateGateway(Request $request, PaymentGateway $gateway): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
            'is_default' => ['required', 'boolean'],
            'allowed_methods' => ['required', 'string', 'in:card_only,wallet_only,card_and_wallet'],
            'credentials' => ['nullable', 'array'],
            'credentials.api_key' => ['nullable', 'string', 'max:500'],
            'credentials.secret_key' => ['nullable', 'string', 'max:500'],
            'credentials.hmac_secret' => ['nullable', 'string', 'max:500'],
            'credentials.merchant_code' => ['nullable', 'string', 'max:255'],
        ]);

        // Guardrail #1: Preserve existing encrypted credentials when submitted empty or masked (`••••`)
        $existingCreds = is_array($gateway->credentials) ? $gateway->credentials : [];
        $incomingCreds = is_array($validated['credentials'] ?? null) ? $validated['credentials'] : [];
        $updatedKeys = [];

        foreach (['api_key', 'secret_key', 'hmac_secret', 'merchant_code'] as $field) {
            $val = isset($incomingCreds[$field]) ? trim((string) $incomingCreds[$field]) : '';
            if ($val === '' || str_starts_with($val, '••••')) {
                continue;
            }
            $existingCreds[$field] = $val;
            $updatedKeys[] = $field;
        }

        if ($validated['is_default'] && $gateway->provider_type === 'online') {
            PaymentGateway::query()
                ->where('provider_type', 'online')
                ->where('id', '!=', $gateway->id)
                ->update(['is_default' => false]);
        }

        $gateway->update([
            'is_active' => (bool) $validated['is_active'],
            'is_default' => (bool) $validated['is_default'],
            'allowed_methods' => $validated['allowed_methods'],
            'credentials' => $existingCreds,
        ]);

        Log::info('finance.gateway.updated', [
            'actor_id' => $actor->id,
            'gateway_code' => $gateway->code,
            'is_active' => $gateway->is_active,
            'is_default' => $gateway->is_default,
            'allowed_methods' => $gateway->allowed_methods,
            'credential_fields_rotated' => $updatedKeys,
        ]);

        return back()->with('success', __('Payment gateway settings saved securely.'));
    }

    public function saveCategoryRoute(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'billable_category_id' => ['required', 'integer', 'exists:billable_categories,id'],
            'payment_gateway_id' => ['nullable', 'integer', 'exists:payment_gateways,id'],
            'allowed_online_methods' => ['nullable', 'string', 'in:card_only,wallet_only,both'],
        ]);

        $allowedMethods = (string) ($validated['allowed_online_methods'] ?? 'both');

        if (empty($validated['payment_gateway_id'])) {
            $existing = PaymentGatewayCategoryRoute::query()
                ->where('billable_category_id', (int) $validated['billable_category_id'])
                ->first();

            if ($existing !== null && $allowedMethods === 'both') {
                $existing->delete();
            } elseif ($existing !== null) {
                $existing->update(['allowed_online_methods' => $allowedMethods]);
            }
        } else {
            PaymentGatewayCategoryRoute::query()->updateOrCreate(
                ['billable_category_id' => (int) $validated['billable_category_id']],
                [
                    'payment_gateway_id' => (int) $validated['payment_gateway_id'],
                    'allowed_online_methods' => $allowedMethods,
                ],
            );
        }

        return back()->with('success', __('Category gateway routing updated.'));
    }

    public function reverifyAttempt(Request $request, PaymentAttempt $attempt): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $gateway = $attempt->gateway ?? PaymentGateway::query()->where('code', $attempt->gateway_code)->first();

        if ($gateway === null) {
            return back()->with('error', __('No configured gateway found for this attempt.'));
        }

        $adapter = new ConfigurableOnlineGatewayAdapter($gateway);
        $result = $adapter->verifyAttempt($attempt);

        PaymentEvent::query()->create([
            'payment_transaction_id' => $attempt->payment_transaction_id,
            'payment_attempt_id' => $attempt->id,
            'gateway_code' => $gateway->code,
            'event_type' => 'admin.reverify',
            'signature_verified' => true,
            'payload' => [
                'actor_id' => $actor->id,
                'verified_status' => $result['status'],
                'verified_at' => $result['verified_at'],
            ],
            'processed_at' => now(),
        ]);

        return back()->with('success', __('Attempt status re-verified against gateway.'));
    }
}
