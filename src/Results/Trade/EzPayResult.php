<?php

namespace Ycs77\NewebPay\Results\Trade;

use Ycs77\NewebPay\Enums\EzPayChannel;
use Ycs77\NewebPay\Results\Result;

class EzPayResult extends Result
{
    /**
     * 確認這筆交易是來自 ezPay 的交易
     */
    public function isEzPay(): bool
    {
        return $this->channelId() instanceof EzPayChannel;
    }

    /**
     * 跨境通路類型
     *
     * 該筆交易之跨境收款通路。
     */
    public function channelId(): ?EzPayChannel
    {
        $channel = $this->data['ChannelID'] ?? null;

        return $channel === null ? null : EzPayChannel::from($channel);
    }

    /**
     * 跨境通路交易序號
     */
    public function channelNo(): ?string
    {
        return $this->data['ChannelNo'] ?? null;
    }

    /**
     * Define the allowed data keys.
     */
    protected function allowedDataKeys(): array
    {
        return [
            'ChannelID',
            'ChannelNo',
        ];
    }
}
