<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentGateway;
use App\Models\Setting;
use App\Payments\Payments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Store currency, default author share, and each gateway's switch and keys. Keys are stored encrypted; secret fields
 * are never shown again — left blank, they keep the stored value.
 */
class PaymentSettingsController extends Controller
{
    public function edit(Payments $payments): View
    {
        $saved = PaymentGateway::all()->keyBy('code');

        return view('admin.payments.edit', [
            'gateways' => collect(Payments::GATEWAYS)->keys()->map(fn (string $code) => [
                'code' => $code,
                'gateway' => $payments->gateway($code),
                'settings' => $saved[$code] ?? new PaymentGateway(['code' => $code, 'enabled' => false, 'test_mode' => true]),
            ]),
            'currency' => Setting::get('store_currency'),
            'share' => Setting::get('author_share_percent'),
            'webhookUrl' => route('payments.stripe.webhook'),
        ]);
    }

    public function update(Request $request, Payments $payments): RedirectResponse
    {
        $data = $request->validate($this->rules($payments));

        DB::transaction(function () use ($data, $payments) {
            Setting::put('store_currency', $data['store_currency']);
            Setting::put('author_share_percent', (int) $data['author_share_percent']);
            foreach ($data['gateways'] ?? [] as $code => $input) {
                $this->saveGateway($code, $input, $payments);
            }
        });

        return back()->with('status', __('Payment settings saved.'));
    }

    private function saveGateway(string $code, array $input, Payments $payments): void
    {
        $settings = PaymentGateway::firstOrNew(['code' => $code]);
        $credentials = $settings->credentials ?? [];
        foreach ($payments->gateway($code)->fields() as $key => $field) {
            $value = trim((string) ($input['credentials'][$key] ?? ''));
            if ($value !== '' || ! $field['secret']) {
                $credentials[$key] = $value;
            }
        }
        $settings->fill(['enabled' => (bool) ($input['enabled'] ?? false), 'test_mode' => (bool) ($input['test_mode'] ?? false), 'credentials' => $credentials])->save();
    }

    private function rules(Payments $payments): array
    {
        $rules = [
            'store_currency' => ['required', Rule::in(Setting::CURRENCIES)],
            'author_share_percent' => ['required', 'integer', 'between:0,100'],
            'gateways' => ['nullable', 'array:'.implode(',', array_keys(Payments::GATEWAYS))],
        ];
        foreach (array_keys(Payments::GATEWAYS) as $code) {
            $rules["gateways.{$code}.enabled"] = ['nullable', 'boolean'];
            $rules["gateways.{$code}.test_mode"] = ['nullable', 'boolean'];
            foreach (array_keys($payments->gateway($code)->fields()) as $key) {
                $rules["gateways.{$code}.credentials.{$key}"] = ['nullable', 'string', 'max:500'];
            }
        }
        // The buyer's browser posts the signed payment form here: only a real https bank address.
        $rules['gateways.nestpay.credentials.gateway_url'][] = 'url:https';

        return $rules;
    }
}
