<?php

namespace Ycs77\NewebPay\Callback\Period;

use Illuminate\Http\Request;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Enums\PeriodType;
use Ycs77\NewebPay\Exceptions\DecryptException;
use Ycs77\NewebPay\Exceptions\NewebPayException;
use Ycs77\NewebPay\Results\Period\CreateResult;

abstract class PeriodCallbackResult
{
    public function __construct(
        protected Crypto $crypto,
        protected array $config
    ) {
        $this->crypto->setHashKey($this->config['hash_key']);
        $this->crypto->setHashIv($this->config['hash_iv']);
    }

    protected function decrypt(Request $request): array
    {
        // 藍新可能直接回傳明文錯誤，但成功結果必須來自加密的 Period。
        if (! $request->has('Period')) {
            $status = $request->input('Status');
            $message = $request->input('Message');

            if (is_string($status) && trim($status) !== '' && $status !== 'SUCCESS' && is_string($message)) {
                throw new NewebPayException($status, $message);
            }
        }

        $period = $this->decryptPeriod($request->input('Period'));
        $status = $period['Status'] ?? null;

        if (! is_string($status) || trim($status) === '' || ! is_string($period['Message'] ?? null)) {
            throw new DecryptException('定期定額回傳資料格式錯誤');
        }

        $result = $period['Result'] ?? null;

        if (! is_array($result) || $result === []) {
            if ($status !== 'SUCCESS') {
                throw new NewebPayException($status, $period['Message']);
            }

            throw new DecryptException('定期定額回傳資料格式錯誤');
        }

        if ($status === 'SUCCESS') {
            foreach (['MerchantID', 'MerchantOrderNo', 'PeriodNo'] as $key) {
                if (! is_string($result[$key] ?? null) || trim($result[$key]) === '') {
                    throw new DecryptException('定期定額回傳資料格式錯誤');
                }
            }
        }

        return $period;
    }

    protected function decryptPeriod(mixed $encrypted): array
    {
        if (! is_string($encrypted) || trim($encrypted) === '') {
            throw new DecryptException('缺少或無效的 Period');
        }

        return $this->crypto->decryptByAES($encrypted);
    }

    protected function createResult(array $period): CreateResult
    {
        if ($period['Status'] !== 'SUCCESS') {
            throw new NewebPayException($period['Status'], $period['Message']);
        }

        $result = $period['Result'];

        if (! is_string($result['PeriodType'] ?? null)
            || PeriodType::tryFrom($result['PeriodType']) === null
            || ! is_string($result['DateArray'] ?? null)
            || ! is_numeric($result['AuthTimes'] ?? null)
            || ! is_numeric($result['PeriodAmt'] ?? null)) {
            throw new DecryptException('定期定額委託建立結果格式錯誤');
        }

        return new CreateResult(['Period' => $period]);
    }
}
