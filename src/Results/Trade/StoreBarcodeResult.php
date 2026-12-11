<?php

namespace Ycs77\NewebPay\Results\Trade;

use Ycs77\NewebPay\Enums\BarcodePayStore;
use Ycs77\NewebPay\Results\Result;

class StoreBarcodeResult extends Result
{
    /**
     * 繳費條碼第一段條碼
     */
    public function barcode1(): string
    {
        return $this->data['Barcode_1'];
    }

    /**
     * 繳費條碼第二段條碼
     */
    public function barcode2(): string
    {
        return $this->data['Barcode_2'];
    }

    /**
     * 繳費條碼第三段條碼
     */
    public function barcode3(): string
    {
        return $this->data['Barcode_3'];
    }

    /**
     * 付款次數
     */
    public function repayTimes(): int
    {
        return $this->data['RepayTimes'];
    }

    /**
     * 繳費超商
     */
    public function payStore(): BarcodePayStore
    {
        return BarcodePayStore::from($this->data['PayStore']);
    }

    /**
     * Define the allowed data keys.
     */
    protected function allowedDataKeys(): array
    {
        return [
            'Barcode_1',
            'Barcode_2',
            'Barcode_3',
            'RepayTimes',
            'PayStore',
        ];
    }
}
