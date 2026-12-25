<?php

namespace Ycs77\NewebPay\Results\Trade;

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\PaymentType;
use Ycs77\NewebPay\Results\BaseResult;
use Ycs77\NewebPay\Results\Concerns;

class CustomerResult extends BaseResult
{
    use Concerns\HasMerchantID;
    use Concerns\HasOrderNo;
    use Concerns\HasPaymentType;
    use Concerns\HasTradeNo;

    /**
     * 交易狀態
     *
     * 1. 若取號成功，則回傳 SUCCESS。
     * 2. 若取號失敗，則回傳錯誤代碼。
     */
    public function status(): string
    {
        return $this->data['TradeInfo']['Status'] ?? '';
    }

    /**
     * 敘述此次交易狀態
     */
    public function message(): string
    {
        return $this->data['TradeInfo']['Message'] ?? '';
    }

    /**
     * 交易金額
     */
    public function amount(): int
    {
        return $this->result['Amt'];
    }

    /**
     * 支付方式
     */
    public function paymentType(): PaymentType
    {
        return PaymentType::from($this->result['PaymentType']);
    }

    /**
     * 是否為 ATM 轉帳付款
     */
    public function hasAtm(): bool
    {
        return $this->hasPaymentType(PaymentType::VACC);
    }

    /**
     * 是否為超商代碼繳費
     */
    public function hasStoreCode(): bool
    {
        return $this->hasPaymentType(PaymentType::CVS);
    }

    /**
     * 是否為超商條碼繳費
     */
    public function hasStoreBarcode(): bool
    {
        return $this->hasPaymentType(PaymentType::BARCODE);
    }

    /**
     * 是否為超商物流付款
     */
    public function hasLgs(): bool
    {
        return $this->hasPaymentType(PaymentType::CVSCOM);
    }

    /**
     * 繳費截止日期
     *
     * @throws \Carbon\Exceptions\InvalidFormatException
     */
    public function expireDate(): ?Carbon
    {
        $expireDate = $this->result['ExpireDate'] ?? null;

        if ($expireDate) {
            return Carbon::createFromFormat('!Y-m-d', $expireDate);
        }

        return null;
    }

    /**
     * 繳費截止時間
     *
     * @throws \Carbon\Exceptions\InvalidFormatException
     */
    public function expireTime(): ?Carbon
    {
        $expireTime = $this->result['ExpireTime'] ?? null;

        if ($expireTime) {
            return Carbon::createFromFormat(str_contains($expireTime, ':') ? 'H:i:s' : 'His', $expireTime);
        }

        return null;
    }

    /**
     * ATM 繳費回傳
     */
    public function atm(): CustomerATMResult
    {
        return new CustomerATMResult($this->result);
    }

    /**
     * 超商代碼繳費回傳
     */
    public function storeCode(): CustomerStoreCodeResult
    {
        return new CustomerStoreCodeResult($this->result);
    }

    /**
     * 超商條碼繳費回傳
     */
    public function storeBarcode(): CustomerStoreBarcodeResult
    {
        return new CustomerStoreBarcodeResult($this->result);
    }

    /**
     * 超商物流回傳
     */
    public function lgs(): CustomerLgsResult
    {
        return new CustomerLgsResult($this->result);
    }

    /**
     * Transform the input data.
     */
    protected function transformData(array $data): array
    {
        $data = parent::transformData($data);
        $data['Status'] = $data['TradeInfo']['Status'] ?? '';

        return $data;
    }

    /**
     * Transform the result data.
     */
    protected function transformResult(array $data): array
    {
        return $data['TradeInfo']['Result'] ?? [];
    }
}
