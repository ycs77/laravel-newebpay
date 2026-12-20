<?php

namespace Ycs77\NewebPay\Resources;

use Ycs77\NewebPay\Builders\EWallet\RefundBuilder;
use Ycs77\NewebPay\Contracts\HttpTransporter;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Factory;

final class EWallet
{
    public function __construct(
        private readonly Factory $factory,
        private readonly Crypto $crypto,
        private readonly HttpTransporter $httpTransporter
    ) {
        //
    }

    public function refund(): RefundBuilder
    {
        return new RefundBuilder(
            $this->factory, $this->crypto, $this->httpTransporter, $this->factory->config()
        );
    }
}
