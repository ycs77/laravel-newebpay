<?php

namespace Ycs77\NewebPay\Testing;

use Ycs77\NewebPay\Options\Options;

final readonly class TestRequest
{
    public function __construct(
        private string $resource,
        private ?string $action,
        private Options $options
    ) {}

    public function resource(): string
    {
        return $this->resource;
    }

    public function action(): ?string
    {
        return $this->action;
    }

    public function options(): Options
    {
        return $this->options;
    }
}
