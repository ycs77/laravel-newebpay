<?php

namespace Ycs77\NewebPay\Results\Period;

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\AuthBank;
use Ycs77\NewebPay\Enums\CreditPaymentMethod;
use Ycs77\NewebPay\Enums\PeriodType;
use Ycs77\NewebPay\Results\BaseResult;
use Ycs77\NewebPay\Results\Concerns;

class CreateResult extends BaseResult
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
     * 委託週期類別
     */
    public function periodType(): PeriodType
    {
        return PeriodType::from($this->result['PeriodType']);
    }

    /**
     * 委託總授權期數
     */
    public function authTimes(): int
    {
        return (int) $this->result['AuthTimes'];
    }

    /**
     * 委託所有授權日期排程
     */
    public function dateArray(): array
    {
        return explode(',', (string) $this->result['DateArray']);
    }

    /**
     * 委託每期金額
     */
    public function periodAmount(): int
    {
        return (int) $this->result['PeriodAmt'];
    }

    /**
     * 委託單號
     */
    public function periodNo(): string
    {
        return $this->result['PeriodNo'];
    }

    /**
     * 每期授權時間
     *
     * 交易模式為 **立即執行十元授權** 或 **立即執行委託金額授權** 時回傳的參數。
     */
    public function authTime(): ?Carbon
    {
        $authTime = $this->result['AuthTime'] ?? null;

        if ($authTime === null || $authTime === '') {
            return null;
        }

        return Carbon::createFromFormat('YmdHis', (string) $authTime);
    }

    /**
     * 藍新金流交易序號
     *
     * 交易模式為 **立即執行十元授權** 或 **立即執行委託金額授權** 時回傳的參數。
     */
    public function tradeNo(): ?string
    {
        return $this->result['TradeNo'] ?? null;
    }

    /**
     * 卡號前六與後四碼
     *
     * 交易模式為 **立即執行十元授權** 或 **立即執行委託金額授權** 時回傳的參數。
     */
    public function cardNo(): ?string
    {
        return $this->result['CardNo'] ?? null;
    }

    /**
     * 授權碼
     *
     * 交易模式為 **立即執行十元授權** 或 **立即執行委託金額授權** 時回傳的參數。
     */
    public function authCode(): ?string
    {
        return $this->result['AuthCode'] ?? null;
    }

    /**
     * 銀行回應碼
     *
     * 00 代表刷卡成功，其餘為刷卡失敗。
     *
     * 交易模式為 **立即執行十元授權** 或 **立即執行委託金額授權** 時回傳的參數。
     */
    public function respondCode(): ?string
    {
        return isset($this->result['RespondCode']) ? (string) $this->result['RespondCode'] : null;
    }

    /**
     * 款項保管銀行
     *
     * 交易模式為 **立即執行十元授權** 或 **立即執行委託金額授權** 時回傳的參數。
     */
    public function escrowBank(): ?string
    {
        return $this->result['EscrowBank'] ?? null;
    }

    /**
     * 收單金融機構
     *
     * 交易模式為 **立即執行十元授權** 或 **立即執行委託金額授權** 時回傳的參數。
     */
    public function authBank(): ?AuthBank
    {
        return isset($this->result['AuthBank']) ? AuthBank::tryFrom($this->result['AuthBank']) : null;
    }

    /**
     * 交易類別
     *
     * 交易模式為 **立即執行十元授權** 或 **立即執行委託金額授權** 時回傳的參數。
     */
    public function paymentMethod(): ?CreditPaymentMethod
    {
        return isset($this->result['PaymentMethod']) ? CreditPaymentMethod::tryFrom($this->result['PaymentMethod']) : null;
    }

    /**
     * Transform the result data.
     */
    protected function transformResult(array $data): array
    {
        return $data['Period']['Result'] ?? [];
    }
}
