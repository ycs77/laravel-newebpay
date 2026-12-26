<?php

namespace Ycs77\NewebPay\Resources;

use Ycs77\NewebPay\Builders\Trade\MPGBuilder;
use Ycs77\NewebPay\Contracts\FormRedirectTransporter;
use Ycs77\NewebPay\Contracts\HttpTransporter;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Factory;
use Ycs77\NewebPay\Url\PrependAppUrl;
use Ycs77\NewebPay\Url\WithSessionIdKey;

/**
 * @mixin \Ycs77\NewebPay\Builders\Trade\MPGBuilder
 */
final readonly class Payment
{
    public function __construct(
        private Factory $factory,
        private Crypto $crypto,
        private HttpTransporter $httpTransporter,
        private FormRedirectTransporter $formRedirectTransporter,
        private WithSessionIdKey $withSessionIdKey,
        private PrependAppUrl $prependAppUrl
    ) {
        //
    }

    public function payment(): MPGBuilder
    {
        return (new MPGBuilder(
            $this->factory, $this->crypto, $this->httpTransporter, $this->withSessionIdKey, $this->prependAppUrl, $this->factory->config()
        ))->setFormRedirectTransporter($this->formRedirectTransporter);
    }

    public function __call(string $method, array $parameters)
    {
        return $this->payment()->$method(...$parameters);
    }
}
