<?php

namespace Ycs77\NewebPay\Enums;

enum PeriodCardStatus: string
{
    /** 持卡人續卡，可正常扣款 */
    case ACTIVE = 'ACTIVE';

    /** 發卡行／持卡人禁止，系統已停扣 */
    case CARD_NOT_ALLOWED = 'CARD_NOT_ALLOWED';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => '持卡人續卡，可正常扣款',
            self::CARD_NOT_ALLOWED => '發卡行／持卡人禁止，系統已停扣',
        };
    }
}
