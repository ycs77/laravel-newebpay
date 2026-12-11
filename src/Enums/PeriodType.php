<?php

namespace Ycs77\NewebPay\Enums;

enum PeriodType: string
{
    /** 固定天期制 */
    case EVERY_FEW_DAYS = 'D';

    /** 每週 */
    case WEEKLY = 'W';

    /** 每月 */
    case MONTHLY = 'M';

    /** 每年 */
    case YEARLY = 'Y';

    public function label(): string
    {
        return match ($this) {
            self::EVERY_FEW_DAYS => '固定天期制',
            self::WEEKLY => '每週',
            self::MONTHLY => '每月',
            self::YEARLY => '每年',
        };
    }
}
