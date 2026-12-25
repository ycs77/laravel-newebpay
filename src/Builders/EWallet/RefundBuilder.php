<?php

namespace Ycs77\NewebPay\Builders\EWallet;

use Ycs77\NewebPay\Attributes\Resource;
use Ycs77\NewebPay\Builders\Builder;
use Ycs77\NewebPay\Enums\PaymentType;
use Ycs77\NewebPay\Exceptions\DecryptException;
use Ycs77\NewebPay\Options\EWallet\RefundOptions;
use Ycs77\NewebPay\Resources\EWallet as EWalletResource;
use Ycs77\NewebPay\Results\EWallet\RefundResult;
use Ycs77\NewebPay\Results\Result;

#[Resource(EWalletResource::class, 'refund')]
final class RefundBuilder extends Builder
{
    private RefundOptions $options;

    protected function boot(): void
    {
        $this->crypto->setHashKey($this->config['hash_key']);
        $this->crypto->setHashIv($this->config['hash_iv']);

        $this->options = new RefundOptions;
        $this->options->merchantId = $this->config['merchant_id'];

        $this->endpoint = '/API/EWallet/refund';
    }

    public function options(): RefundOptions
    {
        return $this->options;
    }

    /**
     * 指定付款方式為玉山 Wallet
     */
    public function withEsunWallet(): self
    {
        $this->options->paymentType = PaymentType::ESUNWALLET;

        return $this;
    }

    /**
     * 指定付款方式為 LINE Pay
     */
    public function withLinePay(): self
    {
        $this->options->paymentType = PaymentType::LINEPAY;

        return $this;
    }

    /**
     * 指定付款方式為台灣 Pay
     *
     * 台灣 Pay 僅支援全額退款，退款金額須等於訂單金額。
     */
    public function withTaiwanPay(): self
    {
        $this->options->paymentType = PaymentType::TAIWANPAY;

        return $this;
    }

    /**
     * 指定付款方式為 TWQR
     */
    public function withTwqr(): self
    {
        $this->options->paymentType = PaymentType::TWQR;

        return $this;
    }

    /**
     * 指定付款方式為支付寶
     */
    public function withEzPayAlipay(): self
    {
        $this->options->paymentType = PaymentType::EZPALIPAY;

        return $this;
    }

    /**
     * 指定付款方式為微信支付
     */
    public function withEzPayWeChat(): self
    {
        $this->options->paymentType = PaymentType::EZPWECHAT;

        return $this;
    }

    /**
     * 商店訂單編號
     */
    public function withOrder(string $orderNo): self
    {
        $this->options->orderNo = $orderNo;

        return $this;
    }

    /**
     * 退款金額
     */
    public function withAmount(int $amount): self
    {
        $this->options->amount = $amount;

        return $this;
    }

    /**
     * 送出電子錢包退款請求
     *
     * @throws \Ycs77\NewebPay\Exceptions\NewebPayException
     * @throws DecryptException
     */
    public function send(): RefundResult
    {
        if (($result = $this->record()) instanceof Result) {
            return $result;
        }

        $requestData = $this->toRequestData();

        $data = $this->sendRequest($requestData, [RefundResult::SUCCESS_STATUS]);

        $this->crypto->verifyHashData(
            $data['EncryptData'],
            (string) ($data['HashData'] ?? '')
        );

        $data['EncryptData'] = $this->crypto->decryptByAES($data['EncryptData']);

        return new RefundResult($data);
    }
}
