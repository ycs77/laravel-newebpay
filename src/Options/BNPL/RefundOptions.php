<?php

namespace Ycs77\NewebPay\Options\BNPL;

use Carbon\Carbon;
use InvalidArgumentException;
use Ycs77\NewebPay\Enums\PaymentType;
use Ycs77\NewebPay\Options\Options;

final class RefundOptions extends Options
{
    public string $merchantId = '';

    public string $orderNo = '';

    public int $amount = 0;

    public PaymentType $paymentType;

    public string $reason = '';

    public function toArray()
    {
        if (trim($this->reason) === '' || mb_strlen($this->reason, 'UTF-8') > 100) {
            throw new InvalidArgumentException('退款原因為必填，且不可超過 100 個字。');
        }

        return [
            'UID_' => $this->merchantId,
            'Version_' => '1.1',
            'EncryptData_' => [
                'MerchantOrderNo' => $this->orderNo,
                'Amt' => $this->amount,
                'TimeStamp' => Carbon::now()->timestamp,
                'PaymentType' => $this->paymentType->value,
                'Reason' => $this->reason,
            ],
            'RespondType_' => 'JSON',
        ];
    }
}
