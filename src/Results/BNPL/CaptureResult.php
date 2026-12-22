<?php

namespace Ycs77\NewebPay\Results\BNPL;

use Carbon\Carbon;
use Ycs77\NewebPay\Results\BaseResult;
use Ycs77\NewebPay\Results\Concerns;

class CaptureResult extends BaseResult
{
    use Concerns\HasOrderNo;
    use Concerns\HasTradeNo;
    use Concerns\HasUid;

    /**
     * 請款金額
     */
    public function amount(): int
    {
        return (int) $this->result['Amount'];
    }

    /**
     * 請款日期
     */
    public function closeDate(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d H:i:s', $this->result['CloseDate']);
    }

    /**
     * Transform the result data.
     */
    protected function transformResult(array $data): array
    {
        return $data['EncryptData'] ?? [];
    }
}
