<?php

namespace Ycs77\NewebPay\Builders\Period;

use InvalidArgumentException;
use Ycs77\NewebPay\Attributes\Resource;
use Ycs77\NewebPay\Builders\Builder;
use Ycs77\NewebPay\Contracts\HttpTransporter;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Enums\PeriodType;
use Ycs77\NewebPay\Exceptions\NewebPayException;
use Ycs77\NewebPay\Factory;
use Ycs77\NewebPay\Options\Period\AlterOptions;
use Ycs77\NewebPay\Resources\Period as PeriodResource;
use Ycs77\NewebPay\Results\Period\AlterResult;
use Ycs77\NewebPay\Results\Result;
use Ycs77\NewebPay\Url\PrependAppUrl;

#[Resource(PeriodResource::class, 'alter')]
final class AlterBuilder extends Builder
{
    private AlterOptions $options;

    public function __construct(
        Factory $factory,
        Crypto $crypto,
        HttpTransporter $httpTransporter,
        private readonly PrependAppUrl $prependAppUrl,
        array $config
    ) {
        parent::__construct($factory, $crypto, $httpTransporter, $config);
    }

    protected function boot(): void
    {
        $this->crypto->setHashKey($this->config['hash_key']);
        $this->crypto->setHashIv($this->config['hash_iv']);

        $this->options = new AlterOptions;
        $this->options->merchantId = $this->config['merchant_id'];

        $this->endpoint = '/MPG/period/AlterAmt';
    }

    public function options(): AlterOptions
    {
        return $this->options;
    }

    /**
     * 商店訂單編號
     */
    public function withOrder(string $orderNo): self
    {
        $this->options->orderNo = $orderNo;

        return $this;
    }

    /**
     * 委託單號
     */
    public function withPeriod(string $periodNo): self
    {
        $this->options->periodNo = $periodNo;

        return $this;
    }

    /**
     * 委託金額
     */
    public function withAmount(int $amount): self
    {
        $this->options->alterAmt = $amount;

        return $this;
    }

    /**
     * 設定此委託於固定天期制觸發
     *
     * @param  int  $day  執行委託的間隔天數（2~999）
     */
    public function everyFewDays(int $day): self
    {
        $this->options->periodType = PeriodType::EVERY_FEW_DAYS;
        $this->options->periodPoint = (string) $day;

        return $this;
    }

    /**
     * 設定此委託於每週觸發
     *
     * @param  int  $weekday  在週幾執行委託（1~7）
     */
    public function weekly(int $weekday): self
    {
        $this->options->periodType = PeriodType::WEEKLY;
        $this->options->periodPoint = (string) $weekday;

        return $this;
    }

    /**
     * 設定此委託於每月觸發
     *
     * @param  int  $day  在每月的第幾天執行委託（1~31）
     */
    public function monthly(int $day): self
    {
        $this->options->periodType = PeriodType::MONTHLY;
        $this->options->periodPoint = str_pad((string) $day, 2, '0', STR_PAD_LEFT);

        return $this;
    }

    /**
     * 設定此委託於每年觸發
     */
    public function yearly(int $month, int $day): self
    {
        $this->options->periodType = PeriodType::YEARLY;
        $this->options->periodPoint = str_pad((string) $month, 2, '0', STR_PAD_LEFT)
            .str_pad((string) $day, 2, '0', STR_PAD_LEFT);

        return $this;
    }

    /**
     * 授權期數
     *
     * @param  int  $times  授權委託的期數（1~99）
     */
    public function times(int $times): self
    {
        $this->options->periodTimes = $times;

        return $this;
    }

    /**
     * 調整信用卡到期日（年月）
     *
     * @param  int  $year  四位數西元年（例如 2029）
     * @param  int  $month  月份（1~12）
     */
    public function creditExpiredAt(int $year, int $month): self
    {
        if ($year < 1000 || $year > 9999) {
            throw new InvalidArgumentException('信用卡到期年份必須為四位數西元年。');
        }

        if ($month < 1 || $month > 12) {
            throw new InvalidArgumentException('信用卡到期月份必須介於 1 到 12 之間。');
        }

        $this->options->extday = substr((string) $year, -2)
            .str_pad((string) $month, 2, '0', STR_PAD_LEFT);

        return $this;
    }

    /**
     * 每期授權結果通知網址
     */
    public function withNotifyUrl(string $url): self
    {
        $url = trim($url);

        $this->options->notifyURL = $url === ''
            ? null
            : $this->prependAppUrl->handle($url);

        return $this;
    }

    /**
     * 送出修改委託金額請求
     *
     * @throws NewebPayException
     */
    public function send(): AlterResult
    {
        if (($result = $this->record()) instanceof Result) {
            return $result;
        }

        $requestData = $this->toRequestData();

        $data = $this->sendRequest($requestData);
        $data['period'] = $this->crypto->decryptByAES($data['period']);

        $status = $data['period']['Status'];
        $message = $data['period']['Message'];

        if ($status !== 'SUCCESS') {
            throw new NewebPayException(
                $status, $message, $requestData['url'], $requestData['formData']
            );
        }

        return new AlterResult($data);
    }
}
