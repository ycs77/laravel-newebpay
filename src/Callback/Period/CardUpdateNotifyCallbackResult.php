<?php

namespace Ycs77\NewebPay\Callback\Period;

use Illuminate\Http\Request;
use Ycs77\NewebPay\Exceptions\DecryptException;
use Ycs77\NewebPay\Results\Period\CardUpdateNotifyResult;

class CardUpdateNotifyCallbackResult extends PeriodCallbackResult
{
    /**
     * 解析並回傳 CAU 信用卡更新通知結果。
     *
     * @throws \Ycs77\NewebPay\Exceptions\DecryptException
     */
    public function result(Request $request): CardUpdateNotifyResult
    {
        // NDNP-1.0.8 §4.3.4 未列出外層欄位，暫依每期通知接收加密的 Period。
        $period = $this->decryptPeriod($request->post('Period'));
        $result = $period['Result'] ?? null;

        if (! is_string($period['Message'] ?? null) || ! is_array($result)
            || ($result['MerchantID'] ?? null) !== $this->config['merchant_id']) {
            throw new DecryptException('信用卡更新通知格式或商店代號錯誤');
        }

        foreach (['MerchantOrderNo', 'PeriodNo', 'cardStatus', 'AlterType'] as $key) {
            if (! is_string($result[$key] ?? null) || trim($result[$key]) === '') {
                throw new DecryptException('信用卡更新通知格式錯誤');
            }
        }

        foreach (['AuthAmt', 'remainingTimes'] as $key) {
            $value = $result[$key] ?? null;
            if ((! is_int($value) && ! is_string($value)) || ! ctype_digit((string) $value)) {
                throw new DecryptException('信用卡更新通知金額或期數錯誤');
            }
        }

        $expiry = $result['newExpiry'] ?? '';
        $next = $result['NextAuthDate'] ?? '';
        if (! is_string($result['scheduleDates'] ?? null)
            || ! is_string($expiry) || ($expiry !== '' && ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $expiry))
            || ! is_string($next) || ($next !== '' && ! $this->validDate($next))) {
            throw new DecryptException('信用卡更新通知效期或排程格式錯誤');
        }

        return new CardUpdateNotifyResult(['Period' => $period]);
    }

    private function validDate(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
