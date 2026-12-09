<?php

namespace Ycs77\NewebPay\Results\Trade;

use Ycs77\NewebPay\Results\Result;

class BitoPayResult extends Result
{
    /**
     * 加密貨幣中英文名稱對照
     */
    protected $cryptoCurrencies = [
        'USDT' => '泰達幣',
        'USDC' => 'USD Coin',
    ];

    /**
     * 實際付款金額
     */
    public function payAmt(): int
    {
        return $this->data['PayAmt'];
    }

    /**
     * 加密貨幣代號
     *
     * * **USDT**: 泰達幣
     * * **USDC**: USD Coin
     */
    public function cryptoCurrency(): string
    {
        return $this->data['CryptoCurrency'];
    }

    /**
     * 加密貨幣名稱
     */
    public function cryptoCurrencyName(): string
    {
        $cryptoCurrency = $this->data['CryptoCurrency'];

        return $this->cryptoCurrencies[$cryptoCurrency] ?? $cryptoCurrency;
    }

    /**
     * 加密貨幣數量
     *
     * 以字串形式返回加密貨幣的浮點數數量。
     */
    public function cryptoAmount(): string
    {
        return $this->data['CryptoAmount'];
    }

    /**
     * 加密貨幣匯率
     *
     * 以字串形式返回加密貨幣對新台幣的浮點數匯率。
     */
    public function cryptoRate(): string
    {
        return $this->data['CryptoRate'];
    }

    /**
     * Define the allowed data keys.
     */
    protected function allowedDataKeys(): array
    {
        return [
            'PayAmt',
            'CryptoCurrency',
            'CryptoAmount',
            'CryptoRate',
        ];
    }
}
