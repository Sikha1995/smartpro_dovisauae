<?php

namespace App\Services\Legacy;

class PaymentService extends LegacyScriptService
{
    /**
     * Handle payment generation using the legacy payment system
     *
     * @param array $data
     * @return array
     */
    public function handle(array $data): array
    {
        $arguments = [
            'customer' => $data['customer_id'],
            'amount' => $data['amount'],
            'date' => $data['tran_date'] ?? '',
            'bank-charge' => $data['bank_charge'] ?? 0,
            'round-of-amount' => $data['rounded_difference'] ?? 0,
            'discount' => $data['discount'] ?? 0,
            'commission' => $data['commission'] ?? 0,
            'bank-account' => $data['bank_acc'] ?? '',
            'dimension-id' => $data['dim_id'] ?? '',
            'payment-method' => $data['payment_method'] ?? '',
            'auth-code' => $data['auth_code'] ?? '',
            'comment' => $data['comment'] ?? '',
            'confirm' => true,
            'json' => true
        ];

        if (isset($data['alloc_invoices'])) {
            $arguments['allocated-invoices'] = json_encode($data['alloc_invoices']);
        }

        $output = $this->executeScript('generate_payment', $arguments);
        
        return json_decode($output, true);
    }
} 