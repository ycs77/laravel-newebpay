<?php

namespace Ycs77\NewebPay\Results\Period;

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\PeriodType;
use Ycs77\NewebPay\Results\BaseResult;

class AlterResult extends BaseResult
{
    /**
     * {@inheritDoc}
     */
    public function status(): string
    {
        return $this->data['period']['Status'];
    }

    /**
     * {@inheritDoc}
     */
    public function message(): string
    {
        return $this->data['period']['Message'] ?? '';
    }

    /**
     * 商店訂單編號
     */
    public function orderNo(): string
    {
        return $this->result['MerOrderNo'];
    }

    /**
     * 委託單號
     */
    public function periodNo(): string
    {
        return $this->result['PeriodNo'];
    }

    /**
     * 委託金額
     */
    public function periodAmount(): ?int
    {
        $amount = $this->result['AlterAmt'] ?? null;

        return in_array($amount, [null, '', '-'], true) ? null : (int) $amount;
    }

    /**
     * 週期類別
     */
    public function periodType(): ?PeriodType
    {
        $type = $this->result['PeriodType'] ?? null;

        return $type === null || $type === '' ? null : PeriodType::from($type);
    }

    /**
     * 交易週期授權時間
     */
    public function periodPoint(): ?string
    {
        $point = $this->result['PeriodPoint'] ?? null;

        return $point === null || $point === '' ? null : (string) $point;
    }

    /**
     * 委託下一次授權金額
     */
    public function newNextAmount(): ?int
    {
        $amount = $this->result['NewNextAmt'] ?? null;

        return in_array($amount, [null, '', '-'], true) ? null : (int) $amount;
    }

    /**
     * 委託下一次授權日期
     */
    public function newNextTime(): ?Carbon
    {
        $time = $this->result['NewNextTime'] ?? null;

        if ($time === null || $time === '') {
            return null;
        }

        return Carbon::createFromFormat('!Y-m-d', (string) $time);
    }

    /**
     * 授權期數
     */
    public function periodTimes(): ?int
    {
        $times = $this->result['PeriodTimes'] ?? null;

        return $times === null || $times === '' ? null : (int) $times;
    }

    /**
     * 信用卡到期日
     *
     * 格式為年月
     */
    public function creditExpiredAt(): ?Carbon
    {
        $date = $this->result['ExtDay'] ?? null;

        if ($date === null || $date === '') {
            return null;
        }

        $date = (string) $date;
        $year = '20'.substr($date, 0, 2);
        $month = substr($date, 2, 2);

        return Carbon::createFromFormat('!Y-m', $year.'-'.$month);
    }

    /**
     * 每期授權結果通知網址
     *
     * 回傳值為 "-" 時表示此次未修改，回傳 null。
     */
    public function notifyUrl(): ?string
    {
        $url = $this->result['NotifyURL'] ?? null;

        if (in_array($url, [null, '', '-'], true)) {
            return null;
        }

        return (string) $url;
    }

    /**
     * Transform the result data.
     */
    protected function transformResult(array $data): array
    {
        return $data['period']['Result'] ?? [];
    }
}
