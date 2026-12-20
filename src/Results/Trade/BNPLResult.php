<?php

namespace Ycs77\NewebPay\Results\Trade;

use Ycs77\NewebPay\Results\Result;

class BNPLResult extends Result
{
    /**
     * 分期-期別
     *
     * 支付工具啟用值帶 1 時固定為 0；帶 2 時帶消費者實際選擇之期別，一次付清為 0。
     */
    public function inst(): int
    {
        return $this->data['Inst'];
    }

    /**
     * 實際付款金額
     */
    public function payAmt(): int
    {
        return $this->data['PayAmt'];
    }

    /**
     * Define the allowed data keys.
     */
    protected function allowedDataKeys(): array
    {
        return [
            'Inst',
            'PayAmt',
        ];
    }
}
