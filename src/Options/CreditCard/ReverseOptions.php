<?php

namespace Ycs77\NewebPay\Options\CreditCard;

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\CreditCardIndexType;
use Ycs77\NewebPay\Options\Options;

final class ReverseOptions extends Options
{
    public string $merchantId = '';

    public int $amount = 0;

    public ?string $orderNo = null;

    public ?string $tradeNo = null;

    public CreditCardIndexType $indexType = CreditCardIndexType::MERCHANT_ORDER_NO;

    public function toArray()
    {
        return [
            'MerchantID_' => $this->merchantId,
            'PostData_' => array_filter([
                'RespondType' => 'JSON',
                'Version' => '1.0',
                'Amt' => $this->amount,
                'MerchantOrderNo' => $this->orderNo,
                'TradeNo' => $this->tradeNo,
                'IndexType' => $this->indexType->value,
                'TimeStamp' => Carbon::now()->timestamp,
            ], fn ($value) => ! is_null($value)),
        ];
    }
}
