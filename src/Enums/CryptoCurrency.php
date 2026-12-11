<?php

namespace Ycs77\NewebPay\Enums;

enum CryptoCurrency: string
{
    /** 泰達幣 */
    case USDT = 'USDT';

    /** USD Coin */
    case USDC = 'USDC';

    public function label(): string
    {
        return match ($this) {
            self::USDT => '泰達幣',
            self::USDC => 'USD Coin',
        };
    }
}
