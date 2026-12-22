<?php

namespace Ycs77\NewebPay\Enums;

enum BNPLRefundType: string
{
    /** 取消交易 */
    case CANCEL = 'cancel';

    /** 退款 */
    case REFUND = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::CANCEL => '取消交易',
            self::REFUND => '退款',
        };
    }
}
