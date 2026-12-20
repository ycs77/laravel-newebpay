<?php

namespace Ycs77\NewebPay\Builders\CreditCard;

use InvalidArgumentException;
use Ycs77\NewebPay\Attributes\Resource;
use Ycs77\NewebPay\Builders\Builder;
use Ycs77\NewebPay\Enums\CreditCardIndexType;
use Ycs77\NewebPay\Options\CreditCard\CaptureOptions;
use Ycs77\NewebPay\Resources\CreditCard as CreditCardResource;
use Ycs77\NewebPay\Results\CreditCard\CaptureResult;
use Ycs77\NewebPay\Results\Result;

#[Resource(CreditCardResource::class, 'capture')]
final class CaptureBuilder extends Builder
{
    private CaptureOptions $options;

    protected function boot(): void
    {
        $this->crypto->setHashKey($this->config['hash_key']);
        $this->crypto->setHashIv($this->config['hash_iv']);

        $this->options = new CaptureOptions;
        $this->options->merchantId = $this->config['merchant_id'];

        $this->endpoint = '/API/CreditCard/Close';
    }

    public function options(): CaptureOptions
    {
        return $this->options;
    }

    /**
     * 商店訂單編號
     *
     * 與藍新金流交易序號二擇一填入
     */
    public function withOrder(string $orderNo): self
    {
        if ($this->options->tradeNo !== '') {
            throw new InvalidArgumentException('商店訂單編號與藍新金流交易序號只能擇一填入');
        }

        $this->options->orderNo = $orderNo;
        $this->options->indexType = CreditCardIndexType::MERCHANT_ORDER_NO;

        return $this;
    }

    /**
     * 藍新金流交易序號
     *
     * 與商店訂單編號二擇一填入
     */
    public function withTrade(string $tradeNo): self
    {
        if ($this->options->orderNo !== '') {
            throw new InvalidArgumentException('商店訂單編號與藍新金流交易序號只能擇一填入');
        }

        $this->options->tradeNo = $tradeNo;
        $this->options->indexType = CreditCardIndexType::TRADE_NO;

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
     * 取消請款
     */
    public function reverse(): self
    {
        $this->options->reverse = true;

        return $this;
    }

    /**
     * 送出信用卡請款請求
     *
     * @throws \Ycs77\NewebPay\Exceptions\NewebPayException
     */
    public function send(): CaptureResult
    {
        if (($result = $this->record()) instanceof Result) {
            return $result;
        }

        $requestData = $this->toRequestData();

        return new CaptureResult($this->sendRequest($requestData));
    }
}
