<?php

namespace Ycs77\NewebPay\Callback\Period;

use Illuminate\Http\Request;
use Ycs77\NewebPay\Exceptions\DecryptException;
use Ycs77\NewebPay\Exceptions\NewebPayException;
use Ycs77\NewebPay\Results\Period\CreateResult;
use Ycs77\NewebPay\Results\Period\NotifyResult;

class NotifyCallbackResult extends PeriodCallbackResult
{
    /**
     * 解析建立委託或每期授權的幕後通知。
     *
     * @throws \Ycs77\NewebPay\Exceptions\DecryptException
     * @throws \Ycs77\NewebPay\Exceptions\NewebPayException
     */
    public function result(Request $request): CreateResult|NotifyResult
    {
        $period = $this->decrypt($request);
        $result = $period['Result'];

        // 建立委託時不一定有 AuthTime，應以委託排程辨識。
        if (isset($result['PeriodType'], $result['DateArray'], $result['AuthTimes'])) {
            return $this->createResult($period);
        }

        $hasOrderNo = is_string($result['OrderNo'] ?? null) && trim($result['OrderNo']) !== '';
        $hasAuthDate = is_string($result['AuthDate'] ?? null) && trim($result['AuthDate']) !== '';

        if ($period['Status'] !== 'SUCCESS') {
            // 授權失敗時可能只回傳部分欄位，保留可辨識的每期授權結果。
            if (! $hasOrderNo && ! $hasAuthDate && ! is_numeric($result['AlreadyTimes'] ?? null)) {
                throw new NewebPayException($period['Status'], $period['Message']);
            }
        } elseif (! $hasOrderNo || ! $hasAuthDate
            || ! is_numeric($result['AlreadyTimes'] ?? null)
            || ! is_numeric($result['TotalTimes'] ?? null)) {
            throw new DecryptException('定期定額授權通知格式錯誤');
        }

        return new NotifyResult(['Period' => $period]);
    }
}
