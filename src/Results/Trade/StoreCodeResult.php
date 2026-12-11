<?php

namespace Ycs77\NewebPay\Results\Trade;

use Ycs77\NewebPay\Enums\PaymentStoreType;
use Ycs77\NewebPay\Results\Result;

class StoreCodeResult extends Result
{
    /**
     * 繳費代碼
     */
    public function codeNo(): string
    {
        return $this->data['CodeNo'];
    }

    /**
     * 繳費門市類別
     */
    public function storeType(): PaymentStoreType
    {
        return PaymentStoreType::from((int) $this->data['StoreType']);
    }

    /**
     * 繳費門市代號
     *
     * 全家回傳門市中文名稱
     */
    public function storeId(): string
    {
        return $this->data['StoreID'];
    }

    /**
     * Define the allowed data keys.
     */
    protected function allowedDataKeys(): array
    {
        return [
            'CodeNo',
            'StoreType',
            'StoreID',
        ];
    }
}
