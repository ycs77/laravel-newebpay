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
     *
     * * **CREDIT**: 信用卡付款
     * * **VACC**: 銀行 ATM 轉帳付款
     * * **WEBATM**: 網路銀行轉帳付款
     * * **BARCODE**: 超商條碼繳費
     * * **CVS**: 超商代碼繳費
     * * **LINEPAY**: LINE Pay 付款
     * * **ESUNWALLET**: 玉山 Wallet
     * * **TAIWANPAY**: 台灣 Pay
     * * **CVSCOM**: 超商取貨付款
     * * **AFTEE**: AFTEE 先享後付
     * * **OPPAY**: 大哥付你分期
     * * **BITOPAY**: BitoPay
     * * **TWQR**: TWQR
     * * **EZPALIPAY**: 支付寶
     * * **EZPWECHAT**: 微信支付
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
     * 是否為 BitoPay 付款
     */
    public function hasBitoPay(): bool
    {
        return $this->hasPaymentType(PaymentType::BITOPAY);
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
     * BitoPay 回傳
     */
    public function bitoPay(): BitoPayResult
    {
        return new BitoPayResult($this->result);
    }

    /**
     * Transform the result data.
     */
    protected function transformResult(array $data): array
    {
        return $data['TradeInfo']['Result'] ?? [];
    }
}
