<?php

namespace Ycs77\NewebPay\Results\Period;

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\PeriodQueryStatus;
use Ycs77\NewebPay\Enums\PeriodType;
use Ycs77\NewebPay\Results\BaseResult;
use Ycs77\NewebPay\Results\Concerns;

class QueryResult extends BaseResult
{
    use Concerns\HasMerchantID;

    /**
     * {@inheritDoc}
     */
    public function status(): string
    {
        return $this->data['period']['status'];
    }

    /**
     * {@inheritDoc}
     */
    public function message(): string
    {
        return $this->data['period']['message'] ?? '';
    }

    /**
     * 商店訂單編號
     */
    public function orderNo(): string
    {
        return $this->result['MerchantOrderNo'];
    }

    /**
     * 委託單號
     */
    public function periodNo(): string
    {
        return $this->result['PeriodNo'];
    }

    /**
     * 每期金額
     */
    public function periodAmount(): int
    {
        return (int) $this->result['PeriodAmt'];
    }

    /**
     * 週期類別
     */
    public function periodType(): PeriodType
    {
        return PeriodType::from($this->result['PeriodType']);
    }

    /**
     * 交易週期授權時間
     */
    public function periodPoint(): string
    {
        return (string) $this->result['PeriodPoint'];
    }

    /**
     * 委託建立日期
     */
    public function createDate(): Carbon
    {
        return Carbon::createFromFormat('!Y-m-d', $this->result['CreateDate']);
    }

    /**
     * 委託狀態
     */
    public function periodStatus(): PeriodQueryStatus
    {
        return PeriodQueryStatus::from($this->result['Status']);
    }

    /**
     * 總授權期數
     */
    public function totalTimes(): int
    {
        return (int) $this->result['TotalTimes'];
    }

    /**
     * 已授權期數（包含授權失敗期數）
     */
    public function alreadyTimes(): int
    {
        return (int) $this->result['AlreadyTimes'];
    }

    /**
     * 下次授權日期
     */
    public function nextAuthDate(): Carbon
    {
        return Carbon::createFromFormat('!Y-m-d', $this->result['NextAuthDate']);
    }

    /**
     * Transform the result data.
     */
    protected function transformResult(array $data): array
    {
        return $data['period']['result'] ?? [];
    }
}
