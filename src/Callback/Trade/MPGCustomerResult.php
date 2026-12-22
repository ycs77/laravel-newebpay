<?php

namespace Ycs77\NewebPay\Callback\Trade;

use Illuminate\Http\Request;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Exceptions\DecryptException;
use Ycs77\NewebPay\Results\Trade\CustomerResult;

class MPGCustomerResult
{
    public function __construct(
        protected Crypto $crypto,
        protected array $config
    ) {
        $this->crypto->setHashKey($this->config['hash_key']);
        $this->crypto->setHashIv($this->config['hash_iv']);
    }

    /**
     * 解析並回傳付款取號結果。
     *
     * @throws \Ycs77\NewebPay\Exceptions\DecryptException
     */
    public function result(Request $request): CustomerResult
    {
        $data = $request->only(
            'Status', 'MerchantID', 'TradeInfo', 'TradeSha', 'Version', 'EncryptType'
        );

        $tradeInfo = $data['TradeInfo'] ?? null;
        $tradeSha = $data['TradeSha'] ?? null;

        if (! is_string($tradeInfo) || ! is_string($tradeSha)) {
            throw new DecryptException('雜湊驗證錯誤');
        }

        $this->crypto->verifyHashData($tradeInfo, $tradeSha);

        $data['TradeInfo'] = $this->crypto->decryptByAES($tradeInfo);

        return new CustomerResult($data);
    }
}
