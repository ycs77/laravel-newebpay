<?php

namespace Ycs77\NewebPay\Enums;

enum BNPLCaptureStatus: int
{
    /** 未請款 */
    case NOT_CAPTURED = 0;

    /** 請款處理中 */
    case PROCESSING = 1;

    /** 請款完成 */
    case COMPLETED = 2;

    /** 請款失敗 */
    case FAILED = 3;

    public function label(): string
    {
        return match ($this) {
            self::NOT_CAPTURED => '未請款',
            self::PROCESSING => '請款處理中',
            self::COMPLETED => '請款完成',
            self::FAILED => '請款失敗',
        };
    }
}
