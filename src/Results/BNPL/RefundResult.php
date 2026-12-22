<?php

namespace Ycs77\NewebPay\Results\BNPL;

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\BNPLRefundType;
use Ycs77\NewebPay\Results\BaseResult;
use Ycs77\NewebPay\Results\Concerns;

class RefundResult extends BaseResult
{
    use Concerns\HasOrderNo;
    use Concerns\HasTradeNo;
    use Concerns\HasUid;

    /**
     * 取消交易／退款金額
     */
    public function amount(): int
    {
        return (int) $this->result['RefundAmount'];
    }

    /**
     * 取消交易／退款日期
     */
    public function refundDate(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d H:i:s', $this->result['RefundDate']);
    }

    /**
     * 取消交易／退款類型
     */
    public function refundType(): BNPLRefundType
    {
        return BNPLRefundType::from($this->result['RefundType']);
    }

    /**
     * Transform the result data.
     */
    protected function transformResult(array $data): array
    {
        return $data['EncryptData'] ?? [];
    }
}
