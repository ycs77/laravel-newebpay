<?php

namespace Ycs77\NewebPay\Results\Trade;

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\OrderStatus;
use Ycs77\NewebPay\Results\Result;

class QueryPaymentStatusResult extends Result
{
    /**
     * 付款資訊
     *
     * 1. 付款方式為超商代碼時，此欄位為超商繳款代碼
     * 2. 付款方式為條碼時，此欄位為繳款條碼。此欄位會將三段條碼資訊用逗號”,”組合後回傳
     * 3. 付款方式為 ATM 轉帳時，此欄位為金融機構的轉帳帳號，括號內為金融機構代碼，例：(031)1234567890
     */
    public function payInfo(): string
    {
        return $this->data['PayInfo'];
    }

    /**
     * 繳費有效期限
     */
    public function expireDate(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d H:i:s', $this->data['ExpireDate']);
    }

    /**
     * 指定轉帳的銀行代碼
     *
     * 只有智慧 ATM 2.0 會有的參數。
     *
     * 填寫之指定消費者轉帳銀行代號，未帶入時回傳一槓。
     */
    public function sourceBankId(): ?string
    {
        return $this->data['SourceBankId'] ?? null;
    }

    /**
     * 指定轉帳的銀行帳號
     *
     * 只有智慧 ATM 2.0 會有的參數。
     *
     * 填寫之指定消費者轉帳銀行帳號，未帶入時回傳一槓。
     */
    public function sourceAccountNo(): ?string
    {
        return $this->data['SourceAccountNo'] ?? null;
    }

    /**
     * 交易狀態
     */
    public function orderStatus(): OrderStatus
    {
        return OrderStatus::from((int) $this->data['OrderStatus']);
    }

    /**
     * Define the allowed data keys.
     */
    protected function allowedDataKeys(): array
    {
        return [
            'PayInfo',
            'ExpireDate',
            'SourceBankId',
            'SourceAccountNo',
            'OrderStatus',
        ];
    }
}
