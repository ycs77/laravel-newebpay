<?php

namespace Ycs77\NewebPay\Enums;

enum PeriodQueryStatus: int
{
    /** 委託單驗證未完成 */
    case PENDING = 0;

    /** 扣款中 */
    case ACTIVE = 1;

    /** 驗證失敗 */
    case FAILED = 2;

    /** 委託終止 */
    case TERMINATED = 3;

    /** 已到期 */
    case EXPIRED = 4;

    /** 暫停委託 */
    case SUSPENDED = 5;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => '委託單驗證未完成',
            self::ACTIVE => '扣款中',
            self::FAILED => '驗證失敗',
            self::TERMINATED => '委託終止',
            self::EXPIRED => '已到期',
            self::SUSPENDED => '暫停委託',
        };
    }
}
