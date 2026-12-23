<?php

namespace Ycs77\NewebPay\Results\Period;

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\AuthBank;
use Ycs77\NewebPay\Results\BaseResult;
use Ycs77\NewebPay\Results\Concerns;

class NotifyResult extends BaseResult
{
    use Concerns\HasMerchantID;
    use Concerns\HasOrderNo;

    /**
     * {@inheritDoc}
     */
    public function status(): string
    {
        return $this->data['Period']['Status'];
    }

    /**
     * {@inheritDoc}
     */
    public function message(): string
    {
        return $this->data['Period']['Message'] ?? '';
    }

    /**
     * 每期授權自訂單號（商店訂單編號_期數）
     */
    public function periodOrderNo(): string
    {
        return $this->result['OrderNo'];
    }

    /**
     * 銀行回應碼
     *
     * 00 代表刷卡成功，其餘為刷卡失敗。
     */
    public function respondCode(): string
    {
        return (string) $this->result['RespondCode'];
    }

    /**
     * 藍新金流交易序號
     */
    public function tradeNo(): string
    {
        return $this->result['TradeNo'];
    }

    /**
     * 委託之本期授權時間
     */
    public function authDate(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d H:i:s', $this->result['AuthDate']);
    }

    /**
     * 委託之總授權期數
     */
    public function totalTimes(): int
    {
        return (int) $this->result['TotalTimes'];
    }

    /**
     * 委託之已授權期數，包含授權失敗期數
     */
    public function alreadyTimes(): int
    {
        return (int) $this->result['AlreadyTimes'];
    }

    /**
     * 委託單本期授權金額
     */
    public function authAmount(): int
    {
        return (int) $this->result['AuthAmt'];
    }

    /**
     * 授權碼
     */
    public function authCode(): string
    {
        return $this->result['AuthCode'];
    }

    /**
     * 款項保管銀行
     */
    public function escrowBank(): ?string
    {
        return $this->result['EscrowBank'] ?? null;
    }

    /**
     * 收單金融機構
     */
    public function authBank(): ?AuthBank
    {
        return isset($this->result['AuthBank']) ? AuthBank::tryFrom($this->result['AuthBank']) : null;
    }

    /**
     * 下期委託授權日期
     *
     * 授權當期若為最後一期，則回覆該期日期
     */
    public function nextAuthDate(): Carbon
    {
        return Carbon::createFromFormat('!Y-m-d', $this->result['NextAuthDate']);
    }

    /**
     * 委託單號
     */
    public function periodNo(): string
    {
        return $this->result['PeriodNo'];
    }

    /**
     * Transform the result data.
     */
    protected function transformResult(array $data): array
    {
        return $data['Period']['Result'] ?? [];
    }
}
