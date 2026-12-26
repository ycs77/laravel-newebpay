<?php

namespace Ycs77\NewebPay\Results\EWallet;

use Carbon\Carbon;
use Ycs77\NewebPay\Results\BaseResult;
use Ycs77\NewebPay\Results\Concerns;

class RefundResult extends BaseResult
{
    use Concerns\HasOrderNo;
    use Concerns\HasTradeNo;
    use Concerns\HasUid;

    public const string SUCCESS_STATUS = '1000';

    /**
     * 請求是否成功
     */
    public function isSuccess(): bool
    {
        return $this->status() === self::SUCCESS_STATUS;
    }

    /**
     * 退款金額
     */
    public function amount(): int
    {
        return (int) $this->result['RefundAmount'];
    }

    /**
     * 退款日期
     */
    public function refundDate(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d H:i:s', $this->result['RefundDate']);
    }

    /**
     * 銀行回傳代碼
     */
    public function bankCode(): string
    {
        return $this->result['BankCode'] ?? '';
    }

    /**
     * 銀行回傳訊息
     */
    public function bankMessage(): string
    {
        return $this->result['BankMessage'] ?? '';
    }

    /**
     * Transform the result data.
     */
    protected function transformResult(array $data): array
    {
        return $data['EncryptData'] ?? [];
    }
}
