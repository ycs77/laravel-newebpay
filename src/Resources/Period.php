<?php

namespace Ycs77\NewebPay\Resources;

use Ycs77\NewebPay\Builders\Period\AlterBuilder;
use Ycs77\NewebPay\Builders\Period\AlterStatusBuilder;
use Ycs77\NewebPay\Builders\Period\CreateBuilder;
use Ycs77\NewebPay\Builders\Period\QueryBuilder;
use Ycs77\NewebPay\Contracts\FormRedirectTransporter;
use Ycs77\NewebPay\Contracts\HttpTransporter;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Factory;
use Ycs77\NewebPay\Url\PrependAppUrl;
use Ycs77\NewebPay\Url\WithSessionIdKey;

final readonly class Period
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

    public function create(): CreateBuilder
    {
        return (new CreateBuilder(
            $this->factory, $this->crypto, $this->httpTransporter, $this->withSessionIdKey, $this->prependAppUrl, $this->factory->config()
        ))->setFormRedirectTransporter($this->formRedirectTransporter);
    }

    public function alterStatus(): AlterStatusBuilder
    {
        return new AlterStatusBuilder(
            $this->factory, $this->crypto, $this->httpTransporter, $this->factory->config()
        );
    }

    public function alter(): AlterBuilder
    {
        return new AlterBuilder(
            $this->factory, $this->crypto, $this->httpTransporter, $this->prependAppUrl, $this->factory->config()
        );
    }

    public function query(): QueryBuilder
    {
        return new QueryBuilder(
            $this->factory, $this->crypto, $this->httpTransporter, $this->factory->config()
        );
    }
}
