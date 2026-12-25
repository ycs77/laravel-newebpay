<?php

namespace Ycs77\NewebPay\Options\Period;

use Carbon\Carbon;
use InvalidArgumentException;
use Ycs77\NewebPay\Enums\LangType;
use Ycs77\NewebPay\Enums\PeriodStartType;
use Ycs77\NewebPay\Enums\PeriodType;
use Ycs77\NewebPay\Options\Options;

final class CreateOptions extends Options
{
    public string $merchantId = '';

    public string $orderNo = '';

    public int $amount = 0;

    public string $itemDescription = '';

    public string $email = '';

    public ?PeriodType $periodType = null;

    public ?string $periodPoint = null;

    public int|string|null $periodTimes = null;

    public PeriodStartType $periodStartType = PeriodStartType::AUTHORIZE_NOW;

    public ?string $periodFirstdate = null;

    public ?string $returnURL = null;

    public ?string $notifyURL = null;

    public ?string $backURL = null;

    public ?bool $emailModify = null;

    public bool $paymentInfo = true;

    public bool $orderInfo = true;

    public ?LangType $lang = null;

    public ?string $periodMemo = null;

    public function toArray()
    {
        PeriodValidator::validate($this->periodType, $this->periodPoint, $this->periodTimes);

        if ($this->lang === LangType::JP) {
            throw new InvalidArgumentException('定期定額付款頁僅支援繁體中文與英文。');
        }

        if ($this->periodFirstdate !== null) {
            if ($this->periodType !== PeriodType::EVERY_FEW_DAYS || $this->periodStartType !== PeriodStartType::NO_AUTHORIZE) {
                throw new InvalidArgumentException('只有固定天期制且建立委託時不授權，才能指定首期授權日。');
            }

            if (! preg_match('~^([0-9]{4})/([0-9]{2})/([0-9]{2})$~D', $this->periodFirstdate, $date)
                || ! checkdate((int) $date[2], (int) $date[3], (int) $date[1])) {
                throw new InvalidArgumentException('首期授權日必須為有效日期（YYYY/MM/DD）。');
            }
        }

        return [
            'MerchantID_' => $this->merchantId,
            'PostData_' => array_filter([
                'RespondType' => 'JSON',
                'Version' => '1.5',
                'TimeStamp' => Carbon::now()->timestamp,
                'LangType' => $this->lang instanceof LangType && $this->lang !== LangType::ZH_TW
                    ? $this->lang->value
                    : null,
                'MerOrderNo' => $this->orderNo,
                'ProdDesc' => $this->itemDescription,
                'PeriodAmt' => $this->amount,
                'PayerEmail' => $this->email,
                'PeriodType' => $this->periodType?->value,
                'PeriodPoint' => $this->periodPoint,
                'PeriodTimes' => $this->periodTimes,
                'PeriodStartType' => $this->periodStartType->value,
                'PeriodFirstdate' => $this->periodFirstdate,
                'ReturnURL' => $this->returnURL,
                'NotifyURL' => $this->notifyURL,
                'BackURL' => $this->backURL,
                'EmailModify' => $this->emailModify === false ? 0 : null,
                'PaymentInfo' => $this->paymentInfo ? null : 'N',
                'OrderInfo' => $this->orderInfo ? null : 'N',
                'PeriodMemo' => $this->periodMemo,
            ], fn ($value) => ! is_null($value)),
        ];
    }
}
