<?php

namespace Ycs77\NewebPay\Options\EWallet;

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\PaymentType;
use Ycs77\NewebPay\Options\Options;

final class RefundOptions extends Options
{
    public string $merchantId = '';

    public string $orderNo = '';

    public int $amount = 0;

    public PaymentType $paymentType;

    public function toArray()
    {
        return [
            'UID_' => $this->merchantId,
            'Version_' => '1.0',
            'EncryptData_' => [
                'MerchantOrderNo' => $this->orderNo,
                'Amount' => $this->amount,
                'TimeStamp' => Carbon::now()->timestamp,
                'PaymentType' => $this->paymentType->value,
            ],
            'RespondType_' => 'JSON',
        ];
    }
}
