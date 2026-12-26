<?php

namespace Ycs77\NewebPay\Results\Trade;

use Ycs77\NewebPay\Enums\TradeStatus;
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
     * 支付狀態
     *
     * 轉人工審核時，ReturnURL 回傳未付款（0），審核完成後才會收到 NotifyURL 通知。
     */
    public function tradeStatus(): TradeStatus
    {
        return TradeStatus::from((int) $this->data['TradeStatus']);
    }

    /**
     * Define the allowed data keys.
     */
    protected function allowedDataKeys(): array
    {
        return [
            'Inst',
            'PayAmt',
            'TradeStatus',
        ];
    }
}
