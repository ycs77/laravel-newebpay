<?php

namespace Ycs77\NewebPay\Builders\Period;

use Ycs77\NewebPay\Attributes\Resource;
use Ycs77\NewebPay\Builders\Builder;
use Ycs77\NewebPay\Exceptions\NewebPayException;
use Ycs77\NewebPay\Options\Period\QueryOptions;
use Ycs77\NewebPay\Resources\Period as PeriodResource;
use Ycs77\NewebPay\Results\Period\QueryResult;
use Ycs77\NewebPay\Results\Result;

#[Resource(PeriodResource::class, 'query')]
final class QueryBuilder extends Builder
{
    private QueryOptions $options;

    protected function boot(): void
    {
        $this->crypto->setHashKey($this->config['hash_key']);
        $this->crypto->setHashIv($this->config['hash_iv']);

        $this->options = new QueryOptions;
        $this->options->merchantId = $this->config['merchant_id'];

        $this->endpoint = '/MPG/period/query';
    }

    public function options(): QueryOptions
    {
        return $this->options;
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
     * 委託單號
     */
    public function withPeriod(string $periodNo): self
    {
        $this->options->periodNo = $periodNo;

        return $this;
    }

    /**
     * 送出委託單查詢請求
     *
     * @throws NewebPayException
     */
    public function send(): QueryResult
    {
        if (($result = $this->record()) instanceof Result) {
            return $result;
        }

        $requestData = $this->toRequestData();

        $data = $this->sendRequest($requestData);
        $data['period'] = $this->crypto->decryptByAES($data['period']);

        $period = $data['period'];
        $status = $period['status'] ?? $period['Status'] ?? '';

        if ($status !== 'SUCCESS') {
            throw new NewebPayException(
                $status, $period['message'] ?? $period['Message'] ?? '', $requestData['url'], $requestData['formData']
            );
        }

        return new QueryResult($data);
    }
}
