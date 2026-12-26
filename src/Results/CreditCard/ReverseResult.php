<?php

namespace Ycs77\NewebPay\Results\CreditCard;

use Ycs77\NewebPay\Contracts\CheckCodeVerifiable;
use Ycs77\NewebPay\Results\BaseResult;
use Ycs77\NewebPay\Results\Concerns;

class ReverseResult extends BaseResult implements CheckCodeVerifiable
{
    use Concerns\HasCheckCode;
    use Concerns\HasMerchantID;
    use Concerns\HasOrderNo;
    use Concerns\HasTradeNo;

    public const string PENDING_STATUS = 'TRA20001';

    /**
     * 金融機構正在批次處理取消授權
     */
    public function isPending(): bool
    {
        return $this->status() === self::PENDING_STATUS;
    }

    public function isFail(): bool
    {
        return ! $this->isPending() && parent::isFail();
    }

    /**
     * 交易金額
     */
    public function amount(): int
    {
        return $this->result['Amt'];
    }
}
