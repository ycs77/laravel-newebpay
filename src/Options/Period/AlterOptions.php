<?php

namespace Ycs77\NewebPay\Options\Period;

use Carbon\Carbon;
use InvalidArgumentException;
use Ycs77\NewebPay\Enums\PeriodType;
use Ycs77\NewebPay\Options\Options;

final class AlterOptions extends Options
{
    public string $merchantId = '';

    public string $orderNo = '';

    public string $periodNo = '';

    public ?int $alterAmt = null;

    public ?PeriodType $periodType = null;

    public ?string $periodPoint = null;

    public ?int $periodTimes = null;

    public ?string $extday = null;

    public ?string $notifyURL = null;

    public function toArray()
    {
        PeriodValidator::validate($this->periodType, $this->periodPoint, $this->periodTimes);

        if ($this->extday !== null && $this->periodTimes === null) {
            throw new InvalidArgumentException('修改信用卡到期年月時必須一併指定總期數。');
        }

        return [
            'MerchantID_' => $this->merchantId,
            'PostData_' => array_filter([
                'RespondType' => 'JSON',
                'Version' => '1.2',
                'TimeStamp' => Carbon::now()->timestamp,
                'MerOrderNo' => $this->orderNo,
                'PeriodNo' => $this->periodNo,
                'AlterAmt' => $this->alterAmt,
                'PeriodType' => $this->periodType?->value,
                'PeriodPoint' => $this->periodPoint,
                'PeriodTimes' => $this->periodTimes,
                'Extday' => $this->extday,
                'NotifyURL' => $this->notifyURL,
            ], fn ($value) => ! is_null($value)),
        ];
    }
}
