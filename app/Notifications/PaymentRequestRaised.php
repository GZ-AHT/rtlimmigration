<?php

namespace App\Notifications;

use App\Models\PaymentRequest;
use App\Support\Money;

/** Tells Accounts that a new payment request has been raised. */
class PaymentRequestRaised extends AppNotification
{
    public function __construct(public readonly PaymentRequest $request) {}

    protected function title(object $notifiable): string
    {
        return __('New payment request raised');
    }

    protected function body(object $notifiable): string
    {
        return __(':student · :type · :amount', [
            'student' => $this->request->student->user->name,
            'type' => $this->request->type->name,
            'amount' => Money::format($this->request->amount, $this->request->currency),
        ]);
    }

    protected function url(object $notifiable): ?string
    {
        return route('accounts.payment-requests.show', $this->request, absolute: false);
    }

    protected function icon(): string
    {
        return 'request_quote';
    }

    protected function category(): string
    {
        return 'payment';
    }
}
