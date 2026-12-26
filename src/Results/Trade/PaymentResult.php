<?php

namespace Ycs77\NewebPay\Results\Trade;

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\PaymentType;
use Ycs77\NewebPay\Results\BaseResult;
use Ycs77\NewebPay\Results\Concerns;

class PaymentResult extends BaseResult
{
    use Concerns\HasMerchantID;
    use Concerns\HasOrderNo;
    use Concerns\HasPaymentType;
    use Concerns\HasTradeNo;

    /**
     * 交易狀態
     *
     * 1. 若交易成功，則回傳 SUCCESS。
     * 2. 若交易失敗，則回傳錯誤代碼。
     * 3. BNPL 轉人工審核時，ReturnURL 仍回傳 SUCCESS，實際付款狀態請以 BNPL()->tradeStatus() 判斷。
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
     * 是否為信用卡付款
     */
    public function hasCredit(): bool
    {
        return $this->hasPaymentType(PaymentType::CREDIT);
    }

    /**
     * 是否為 ATM 或 WebATM 付款
     */
    public function hasAtm(): bool
    {
        return $this->hasPaymentType(
            PaymentType::VACC,
            PaymentType::WEBATM,
        );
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
     * 是否為跨境支付
     */
    public function hasEzPay(): bool
    {
        return $this->ezPay()->isEzPay();
    }

    /**
     * 是否為玉山 Wallet 付款
     */
    public function hasEsunWallet(): bool
    {
        return $this->hasPaymentType(PaymentType::ESUNWALLET);
    }

    /**
     * 是否為台灣 Pay 付款
     */
    public function hasTaiwanPay(): bool
    {
        return $this->hasPaymentType(PaymentType::TAIWANPAY);
    }

    /**
     * 是否為 BitoPro 付款
     */
    public function hasBitoPro(): bool
    {
        return $this->hasPaymentType(PaymentType::BITOPRO);
    }

    /**
     * 是否為 BNPL 先買後付
     */
    public function hasBNPL(): bool
    {
        return $this->hasPaymentType(
            PaymentType::AFTEE,
            PaymentType::OPPAY,
        );
    }

    /**
     * 支付完成時間
     *
     * 當使用超商取貨服務時，本欄位的值會以空值回傳
     *
     * @throws \Carbon\Exceptions\InvalidFormatException
     */
    public function payTime(): ?Carbon
    {
        $payTime = $this->result['PayTime'] ?? null;

        if ($payTime) {
            return Carbon::createFromFormat('Y-m-d H:i:s', $payTime);
        }

        return null;
    }

    /**
     * 付款人取號或交易時的 IP
     */
    public function ip(): string
    {
        return $this->result['IP'];
    }

    /**
     * 款項保管銀行
     *
     * 如商店是直接與收單機構簽約的閘道模式如：支付寶-玉山銀行、LINE Pay，
     * 當使用信用卡支付時，本欄位的值會以空值回傳。
     */
    public function escrowBank(): ?string
    {
        return $this->result['EscrowBank'];
    }

    /**
     * 信用卡支付回傳（一次付清、Google Pay、Samaung Pay、國民旅遊卡、銀聯）
     */
    public function credit(): CreditResult
    {
        return new CreditResult($this->result);
    }

    /**
     * WEBATM、ATM 繳費回傳
     */
    public function atm(): ATMResult
    {
        return new ATMResult($this->result);
    }

    /**
     * 超商代碼繳費回傳
     */
    public function storeCode(): StoreCodeResult
    {
        return new StoreCodeResult($this->result);
    }

    /**
     * 超商條碼繳費回傳
     */
    public function storeBarcode(): StoreBarcodeResult
    {
        return new StoreBarcodeResult($this->result);
    }

    /**
     * 超商物流回傳
     */
    public function lgs(): LgsResult
    {
        return new LgsResult($this->result);
    }

    /**
     * 跨境支付回傳 (簡單付微信支付、簡單付支付寶)
     */
    public function ezPay(): EzPayResult
    {
        return new EzPayResult($this->result);
    }

    /**
     * 玉山 Wallet 回傳
     */
    public function esunWallet(): EsunWalletResult
    {
        return new EsunWalletResult($this->result);
    }

    /**
     * 台灣 Pay 回傳
     */
    public function taiwanPay(): TaiwanPayResult
    {
        return new TaiwanPayResult($this->result);
    }

    /**
     * BitoPro 回傳
     */
    public function bitoPro(): BitoProResult
    {
        return new BitoProResult($this->result);
    }

    /**
     * BNPL 先買後付回傳
     */
    public function BNPL(): BNPLResult
    {
        return new BNPLResult($this->result);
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
