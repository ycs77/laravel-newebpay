<?php

namespace Ycs77\NewebPay\Results\Period;

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\PeriodCardStatus;
use Ycs77\NewebPay\Results\Concerns;
use Ycs77\NewebPay\Results\Result;

class CardUpdateNotifyResult extends Result
{
    use Concerns\HasMerchantID;
    use Concerns\HasOrderNo;

    /**
     * 更新狀態訊息
     */
    public function message(): string
    {
        return $this->data['Period']['Message'] ?? '';
    }

    /**
     * 委託單號
     */
    public function periodNo(): string
    {
        return $this->result['PeriodNo'];
    }

    /**
     * 該委託目前狀態
     */
    public function alterType(): string
    {
        return $this->result['AlterType'];
    }

    /**
     * 卡片狀態
     *
     * 僅 PeriodCardStatus::ACTIVE 表示可正常扣款，未知狀態回傳 null。
     */
    public function cardStatus(): ?PeriodCardStatus
    {
        return isset($this->result['cardStatus'])
            ? PeriodCardStatus::tryFrom($this->result['cardStatus'])
            : null;
    }

    /**
     * 信用卡新到期日
     *
     * 格式為年月（YYYY-MM），僅在到期日變更時傳回，未提供時為 null。
     */
    public function creditExpiredAt(): ?Carbon
    {
        $expiry = $this->result['newExpiry'] ?? '';

        return $expiry === '' ? null : Carbon::createFromFormat('!Y-m', $expiry);
    }

    /**
     * 委託單每期授權金額
     */
    public function authAmount(): int
    {
        return (int) $this->result['AuthAmt'];
    }

    /**
     * 尚未執行扣款的剩餘期數
     */
    public function remainingTimes(): int
    {
        return (int) $this->result['remainingTimes'];
    }

    /**
     * 下次授權日期
     *
     * 授權當期若為最後一期，則回覆該期日期；停扣未提供時為 null。
     */
    public function nextAuthDate(): ?Carbon
    {
        $date = $this->result['NextAuthDate'] ?? '';

        return $date === '' ? null : Carbon::createFromFormat('!Y-m-d', $date);
    }

    /**
     * 尚未執行扣款的所有授權日期排程
     *
     * 暫依 DateArray 的逗號分隔格式解析。
     *
     * @return string[]
     */
    public function scheduleDates(): array
    {
        $dates = $this->result['scheduleDates'] ?? '';

        return $dates === '' ? [] : explode(',', $dates);
    }

    /**
     * Transform the result data.
     */
    protected function transformResult(array $data): array
    {
        return $data['Period']['Result'] ?? [];
    }
}
