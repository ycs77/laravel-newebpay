<?php

namespace Ycs77\NewebPay\Callback\Period;

use Illuminate\Http\Request;
use Ycs77\NewebPay\Results\Period\CreateResult;

class CreateCallbackResult extends PeriodCallbackResult
{
    /**
     * 解析並回傳定期定額委託結果。
     *
     * @throws \Ycs77\NewebPay\Exceptions\DecryptException
     * @throws \Ycs77\NewebPay\Exceptions\NewebPayException
     */
    public function result(Request $request): CreateResult
    {
        return $this->createResult($this->decrypt($request));
    }
}
