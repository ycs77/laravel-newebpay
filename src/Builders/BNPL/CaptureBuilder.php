<?php

namespace Ycs77\NewebPay\Builders\BNPL;

use Ycs77\NewebPay\Attributes\Resource;
use Ycs77\NewebPay\Builders\Builder;
use Ycs77\NewebPay\Enums\PaymentType;
use Ycs77\NewebPay\Options\BNPL\CaptureOptions;
use Ycs77\NewebPay\Resources\BNPL as BNPLResource;
use Ycs77\NewebPay\Results\BNPL\CaptureResult;
use Ycs77\NewebPay\Results\Result;

#[Resource(BNPLResource::class, 'capture')]
final class CaptureBuilder extends Builder
{
    private CaptureOptions $options;

    protected function boot(): void
    {
        $this->crypto->setHashKey($this->config['hash_key']);
        $this->crypto->setHashIv($this->config['hash_iv']);

        $this->options = new CaptureOptions;
        $this->options->merchantId = $this->config['merchant_id'];

        $this->endpoint = '/API/Bnpl/settle';
    }

    public function options(): CaptureOptions
    {
        return $this->options;
    }

    /**
     * 指定付款方式為 AFTEE 先享後付
     */
    public function withAftee(): self
    {
        $this->options->paymentType = PaymentType::AFTEE;

        return $this;
    }

    /**
     * 指定付款方式為大哥付你分期（OPPAY）
     */
    public function withOppay(): self
    {
        $this->options->paymentType = PaymentType::OPPAY;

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
     * 請款金額
     */
    public function withAmount(int $amount): self
    {
        $this->options->amount = $amount;

        return $this;
    }

    /**
     * 送出 BNPL 先買後付請款請求
     *
     * @throws \Ycs77\NewebPay\Exceptions\NewebPayException
     * @throws \Ycs77\NewebPay\Exceptions\DecryptException
     */
    public function send(): CaptureResult
    {
        if (($result = $this->record()) instanceof Result) {
            return $result;
        }

        $requestData = $this->toRequestData();

        $data = $this->sendRequest($requestData);

        $this->crypto->verifyHashData(
            $data['EncryptData'],
            (string) ($data['HashData'] ?? '')
        );

        $data['EncryptData'] = $this->crypto->decryptByAES($data['EncryptData']);

        return new CaptureResult($data);
    }
}
