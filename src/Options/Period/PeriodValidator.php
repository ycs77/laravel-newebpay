<?php

namespace Ycs77\NewebPay\Options\Period;

use InvalidArgumentException;
use Ycs77\NewebPay\Enums\PeriodType;

/** @internal */
final class PeriodValidator
{
    public static function validate(?PeriodType $type, ?string $point, int|string|null $times): void
    {
        if ($times !== null && $times !== 'NE' && ! preg_match('/^[1-9][0-9]?$/D', (string) $times)) {
            throw new InvalidArgumentException('有限期授權的總期數必須介於 1 到 99 之間。');
        }

        if (! $type instanceof PeriodType || $point === null) {
            return;
        }

        $valid = ctype_digit($point) && match ($type) {
            PeriodType::EVERY_FEW_DAYS => strlen($point) <= 3 && (int) $point >= 2,
            PeriodType::WEEKLY => strlen($point) === 1 && $point >= 1 && $point <= 7,
            PeriodType::MONTHLY => strlen($point) === 2 && $point >= 1 && $point <= 31,
            // 年週期不指定年份，以閏年檢查月日，保留 2 月 29 日。
            PeriodType::YEARLY => strlen($point) === 4 && checkdate((int) substr($point, 0, 2), (int) substr($point, 2), 2000),
        };

        if (! $valid) {
            throw new InvalidArgumentException('授權週期的執行時間（PeriodPoint）無效。');
        }
    }
}
