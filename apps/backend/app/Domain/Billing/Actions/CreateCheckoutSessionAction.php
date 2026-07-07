<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Http;

final class CreateCheckoutSessionAction
{
    public function __construct() {}

    /**
     * @return array{checkoutUrl: string|null, plan: string, mode: string}
     */
    public function __invoke(User $user, string $plan): array
    {
        if (! in_array($plan, ['pro', 'team'], true)) {
            abort(422, __('errors.billing_invalid_plan'));
        }

        $secret = (string) config('plans.stripe.secret');

        if ($secret === '') {
            return [
                'checkoutUrl' => null,
                'plan' => $plan,
                'mode' => 'manual',
            ];
        }

        $priceId = config('plans.stripe.price_ids.'.$plan);

        if (! is_string($priceId) || $priceId === '') {
            return [
                'checkoutUrl' => null,
                'plan' => $plan,
                'mode' => 'manual',
            ];
        }

        $response = Http::withToken($secret)
            ->asForm()
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => 'subscription',
                'success_url' => config('plans.stripe.success_url'),
                'cancel_url' => config('plans.stripe.cancel_url'),
                'customer_email' => $user->email,
                'client_reference_id' => (string) $user->id,
                'line_items[0][price]' => $priceId,
                'line_items[0][quantity]' => 1,
                'metadata[plan]' => $plan,
                'metadata[user_id]' => (string) $user->id,
            ]);

        if (! $response->successful()) {
            abort(502, __('errors.billing_checkout_failed'));
        }

        return [
            'checkoutUrl' => $response->json('url'),
            'plan' => $plan,
            'mode' => 'stripe',
        ];
    }
}
