<?php

namespace Ycs77\NewebPay\Results\Trade;

use Ycs77\NewebPay\Enums\AuthBank;
use Ycs77\NewebPay\Enums\CaptureStatus;
use Ycs77\NewebPay\Enums\CreditPaymentMethod;
use Ycs77\NewebPay\Enums\RefundStatus;
use Ycs77\NewebPay\Results\Result;

class QueryCreditResult extends Result
{
    /**
     * 金融機構回應碼
     */
    public function respondCode(): ?string
    {
        return $this->data['RespondCode'] ?? null;
    }

    /**
     * 授權碼
     */
    public function auth(): ?string
    {
        return $this->data['Auth'] ?? null;
    }

    /**
     * ECI 值
     *
     * 3D 回傳值 eci=1,2,5,6，代表為 3D 交易。
     */
    public function ECI(): ?string
    {
        return $this->data['ECI'] ?? null;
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
     */
    public function backBalance(): int
    {
        return $this->data['BackBalance'];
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
     * 銀行回覆此次信用卡授權結果狀態
     */
    public function respondMsg(): string
    {
        return $this->data['RespondMsg'];
    }

    /**
     * 分期-期別
     */
    public function inst(): int
    {
        return $this->data['Inst'];
    }

    /**
     * 分期-首期金額
     */
    public function instFirst(): int
    {
        return $this->data['InstFirst'];
    }

    /**
     * 分期-每期金額
     */
    public function instEach(): int
    {
        return $this->data['InstEach'];
    }

    /**
     * 交易類別
     */
    public function paymentMethod(): CreditPaymentMethod
    {
        return CreditPaymentMethod::from($this->data['PaymentMethod']);
    }

    /**
     * 卡號前六碼
     */
    public function card6No(): string
    {
        return $this->data['Card6No'];
    }

    /**
     * 卡號末四碼
     */
    public function card4No(): string
    {
        return $this->data['Card4No'];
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
            'Auth',
            'ECI',
            'CloseAmt',
            'CloseStatus',
            'BackBalance',
            'BackStatus',
            'RespondMsg',
            'Inst',
            'InstFirst',
            'InstEach',
            'PaymentMethod',
            'Card6No',
            'Card4No',
            'AuthBank',
        ];
    }
}
