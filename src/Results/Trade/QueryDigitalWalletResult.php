<?php

namespace Ycs77\NewebPay\Results\Trade;

use Ycs77\NewebPay\Enums\AuthBank;
use Ycs77\NewebPay\Enums\CaptureStatus;
use Ycs77\NewebPay\Enums\PaymentType;
use Ycs77\NewebPay\Enums\RefundStatus;
use Ycs77\NewebPay\Results\Result;

class QueryDigitalWalletResult extends Result
{
    /**
     * 金融機構回應碼
     */
    public function respondCode(): ?string
    {
        return $this->data['RespondCode'] ?? null;
    }

    /**
     * 請款金額
     */
    public function closeAmt(): ?int
    {
        return $this->data['CloseAmt'] ?? null;
    }

    /**
     * 請款狀態
     */
    public function closeStatus(): CaptureStatus
    {
        return CaptureStatus::from((int) $this->data['CloseStatus']);
    }

    /**
     * 可退款餘額
     *
     * 1. 若此筆交易未發動退款，則本欄位回傳值為可退款金額
     * 2. 若此筆交易已發動退款，則本欄位回傳值為可退款餘額
     * 3. 目前不支援 LINE Pay
     */
    public function backBalance(): ?int
    {
        return $this->data['BackBalance'] ?? null;
    }

    /**
     * 退款狀態
     */
    public function backStatus(): RefundStatus
    {
        return RefundStatus::from((int) $this->data['BackStatus']);
    }

    /**
     * 授權結果訊息
     *
     * 銀行回覆此次電子錢包授權結果狀態
     */
    public function respondMsg(): string
    {
        return $this->data['RespondMsg'];
    }

    /**
     * 交易類別
     */
    public function paymentMethod(): PaymentType
    {
        return match ($this->data['PaymentMethod']) {
            'EZALIPAY' => PaymentType::EZPALIPAY,
            'EZWECHAT' => PaymentType::EZPWECHAT,
            default => PaymentType::from($this->data['PaymentMethod']),
        };
    }

    /**
     * 收單金融機構
     */
    public function authBank(): AuthBank
    {
        return AuthBank::from($this->data['AuthBank']);
    }

    /**
     * Define the allowed data keys.
     */
    protected function allowedDataKeys(): array
    {
        return [
            'RespondCode',
            'CloseAmt',
            'CloseStatus',
            'BackBalance',
            'BackStatus',
            'RespondMsg',
            'PaymentMethod',
            'AuthBank',
        ];
    }
}
