<?php

namespace Ycs77\NewebPay\Resources;

use Ycs77\NewebPay\Builders\BNPL\CaptureBuilder;
use Ycs77\NewebPay\Builders\BNPL\RefundBuilder;
use Ycs77\NewebPay\Contracts\HttpTransporter;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Factory;

final class BNPL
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

    public function capture(): CaptureBuilder
    {
        return new CaptureBuilder(
            $this->factory, $this->crypto, $this->httpTransporter, $this->factory->config()
        );
    }
}
