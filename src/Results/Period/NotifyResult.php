<?php

namespace Ycs77\NewebPay\Results\Period;

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\AuthBank;
use Ycs77\NewebPay\Results\BaseResult;

class NotifyResult extends BaseResult
{
    /**
     * 藍新金流商店代號
     */
    public function merchantID(): ?string
    {
        $merchantID = $this->result['MerchantID'] ?? null;

        return $merchantID === '' ? null : $merchantID;
    }

    /**
     * 商店自訂訂單編號
     */
    public function orderNo(): ?string
    {
        $orderNo = $this->result['MerchantOrderNo'] ?? null;

        return $orderNo === '' ? null : $orderNo;
    }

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
    public function periodOrderNo(): ?string
    {
        $orderNo = $this->result['OrderNo'] ?? null;

        return $orderNo === '' ? null : $orderNo;
    }

    /**
     * 銀行回應碼
     *
     * 00 及 0000 都代表刷卡成功，其餘為刷卡失敗。
     */
    public function respondCode(): ?string
    {
        $code = $this->result['RespondCode'] ?? null;

        return $code === null || $code === '' ? null : (string) $code;
    }

    /**
     * 藍新金流交易序號
     */
    public function tradeNo(): ?string
    {
        $tradeNo = $this->result['TradeNo'] ?? null;

        return $tradeNo === '' ? null : $tradeNo;
    }

    /**
     * 委託之本期授權時間
     */
    public function authDate(): ?Carbon
    {
        $date = $this->result['AuthDate'] ?? null;

        if ($date === null || $date === '') {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d H:i:s', $date);
    }

    /**
     * 委託之總授權期數
     */
    public function totalTimes(): ?int
    {
        $times = $this->result['TotalTimes'] ?? null;

        return $times === null || $times === '' ? null : (int) $times;
    }

    /**
     * 委託之已授權期數，包含授權失敗期數
     */
    public function alreadyTimes(): ?int
    {
        $times = $this->result['AlreadyTimes'] ?? null;

        return $times === null || $times === '' ? null : (int) $times;
    }

    /**
     * 委託單本期授權金額
     */
    public function authAmount(): ?int
    {
        $amount = $this->result['AuthAmt'] ?? null;

        return $amount === null || $amount === '' ? null : (int) $amount;
    }

    /**
     * 授權碼
     */
    public function authCode(): ?string
    {
        $authCode = $this->result['AuthCode'] ?? null;

        return $authCode === '' ? null : $authCode;
    }

    /**
     * 款項保管銀行
     */
    public function escrowBank(): ?string
    {
        $bank = $this->result['EscrowBank'] ?? null;

        return $bank === '' ? null : $bank;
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
    public function nextAuthDate(): ?Carbon
    {
        $date = $this->result['NextAuthDate'] ?? null;

        if ($date === null || $date === '') {
            return null;
        }

        return Carbon::createFromFormat('!Y-m-d', $date);
    }

    /**
     * 委託單號
     */
    public function periodNo(): ?string
    {
        $periodNo = $this->result['PeriodNo'] ?? null;

        return $periodNo === '' ? null : $periodNo;
    }

    /**
     * Transform the result data.
     */
    protected function transformResult(array $data): array
    {
        return $data['Period']['Result'] ?? [];
    }
}
