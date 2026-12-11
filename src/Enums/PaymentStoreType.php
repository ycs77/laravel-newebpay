<?php

namespace Ycs77\NewebPay\Enums;

enum PaymentStoreType: int
{
    /** 7-ELEVEN */
    case SEVEN_ELEVEN = 1;

    /** 全家 */
    case FAMILY_MART = 2;

    /** OK mart */
    case OK_MART = 3;

    /** 萊爾富 */
    case HI_LIFE = 4;

    public function label(): string
    {
        return match ($this) {
            self::SEVEN_ELEVEN => '7-11',
            self::FAMILY_MART => '全家',
            self::OK_MART => 'OK',
            self::HI_LIFE => '萊爾富',
        };
    }
}
