<?php

namespace Ycs77\NewebPay\Options\Trade;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Arr;
use InvalidArgumentException;
use Ycs77\NewebPay\Enums\AfteeInst;
use Ycs77\NewebPay\Enums\AtmBank;
use Ycs77\NewebPay\Enums\AtmSourceType;
use Ycs77\NewebPay\Enums\BNPLCaptureMode;
use Ycs77\NewebPay\Enums\CreditInst;
use Ycs77\NewebPay\Enums\CreditRememberDemand;
use Ycs77\NewebPay\Enums\CVSCOM;
use Ycs77\NewebPay\Enums\LangType;
use Ycs77\NewebPay\Enums\LgsType;
use Ycs77\NewebPay\Enums\NTCBLocate;
use Ycs77\NewebPay\Enums\OppayFeePayer;
use Ycs77\NewebPay\Enums\WalletDisplayMode;
use Ycs77\NewebPay\Options\Options;

final class MPGOptions extends Options
{
    public string $merchantId = '';

    public string $version = '2.3';

    public bool $threeDSecure = false;

    public ?LangType $lang = null;

    public string $orderNo = '';

    public int $amount = 0;

    public string $itemDescription = '';

    /** @var array<int, array{
     *     ItemName: string,
     *     ItemAmt: int,
     *     ItemType: int,
     *     ItemOrderNo: string,
     *     LinepayActiveCode?: string,
     *     LinepayActiveAmount?: int,
     *     LinepayActiveQuantity?: int
     * }> */
    public array $items = [];

    public ?int $tradeLimit = null;

    public int|string|DateTimeInterface|null $expireDate = null;

    public int|string|DateTimeInterface|null $expireTime = null;

    public ?string $returnURL = null;

    public ?string $notifyURL = null;

    public ?string $customerURL = null;

    public ?string $clientBackURL = null;

    public ?string $email = null;

    public ?bool $emailModify = null;

    public ?string $orderComment = null;

    public bool $credit = false;

    public bool $creditRed = false;

    public CreditInst|array $creditInstallment = CreditInst::NONE;

    public bool $webAtm = false;

    public bool $atmTransfer = false;

    public AtmBank|array|null $bank = null;

    public ?AtmSourceType $sourceType = null;

    public ?string $sourceBankId = null;

    public ?string $sourceAccountNo = null;

    public bool $nationalTravelCard = false;

    public ?NTCBLocate $nationalTravelCardLocate = null;

    public ?string $nationalTravelCardStartDate = null;

    public ?string $nationalTravelCardEndDate = null;

    public bool $applePay = false;

    public bool $googlePay = false;

    public bool $samsungPay = false;

    public bool $linePay = false;

    public ?string $linePayImageUrl = null;

    public bool $twqr = false;

    public ?int $twqrLifetime = null;

    public bool $unionPay = false;

    public bool $americanExpress = false;

    public bool $esunWallet = false;

    public bool $taiwanPay = false;

    public ?WalletDisplayMode $walletDisplayMode = null;

    public bool $bitoPay = false;

    public bool $ezPayWeChat = false;

    public bool $ezPayAlipay = false;

    public bool $cvsCode = false;

    public bool $barcode = false;

    public bool $aftee = false;

    /** @var AfteeInst|list<AfteeInst> */
    public AfteeInst|array $afteeInstallment = AfteeInst::NONE;

    public int|DateTimeInterface|null $afteeExpireTime = null;

    public ?OppayFeePayer $oppay = null;

    public ?BNPLCaptureMode $bnplCapture = null;

    public ?string $creditRememberIdentifier = null;

    public ?CreditRememberDemand $creditRememberDemand = null;

    public ?CVSCOM $cvscom = null;

    public ?LgsType $lgsType = null;

    public function toArray()
    {
        $this->validateOrderDetail();

        $tradeData = [
            'MerchantID' => $this->merchantId,
            'RespondType' => 'JSON',
            'TimeStamp' => Carbon::now()->timestamp,
            'Version' => $this->version,
            'P3D' => $this->threeDSecure ? 1 : null,
            'LangType' => $this->lang?->value,
            'MerchantOrderNo' => $this->orderNo,
            'Amt' => $this->amount,
            'ItemDesc' => $this->itemDescription,
            'TradeLimit' => $this->tradeLimit,
            'ReturnURL' => $this->returnURL,
            'NotifyURL' => $this->notifyURL,
            'CustomerURL' => $this->customerURL,
            'ClientBackURL' => $this->clientBackURL,
            'Email' => $this->email,
            'EmailModify' => $this->emailModify === false ? 0 : null,
            'OrderComment' => $this->orderComment,
            'SourceType' => $this->sourceType?->value,
            'SourceBankId' => $this->sourceBankId,
            'SourceAccountNo' => $this->sourceAccountNo,
            'TokenTerm' => $this->creditRememberIdentifier,
            'TokenTermDemand' => $this->creditRememberDemand?->value,
            'WalletDisplayMode' => $this->walletDisplayMode?->value,
            'OPPAY' => $this->oppay?->value,
            'BNPL_Capture' => $this->bnplCapture?->value,
            'CVSCOM' => $this->cvscom?->value,
            'LgsType' => $this->lgsType?->value,
        ];

        // 繳費有效期限
        $expireDate = $this->expireDate === '' ? null : $this->expireDate;
        $expireTime = $this->expireTime === '' ? null : $this->expireTime;

        if (is_int($expireTime)) {
            $baseDate = match (true) {
                $expireDate === null => Carbon::now(),
                is_int($expireDate) => Carbon::now()->addDays($expireDate),
                $expireDate instanceof DateTimeInterface => Carbon::instance($expireDate)->copy(),
                default => Carbon::parse($expireDate)->setTimeFrom(Carbon::now()),
            };

            $date = $baseDate->addMinutes($expireTime);

            $tradeData['ExpireDate'] = $date->format('Ymd');
            $tradeData['ExpireTime'] = $date->format('His');
        } else {
            if ($expireDate !== null) {
                $tradeData['ExpireDate'] = match (true) {
                    is_int($expireDate) => Carbon::now()->addDays($expireDate)->format('Ymd'),
                    $expireDate instanceof DateTimeInterface => $expireDate->format('Ymd'),
                    default => Carbon::parse($expireDate)->format('Ymd'),
                };
            }
            if ($expireTime !== null) {
                $tradeData['ExpireTime'] = $expireTime instanceof DateTimeInterface
                    ? $expireTime->format('His')
                    : Carbon::createFromFormat('H:i:s', $expireTime)->format('His');
            }
        }

        // 銀行相關支付方式
        if ($this->credit) {
            $tradeData['CREDIT'] = 1;
        }
        if ($this->creditRed) {
            $tradeData['CreditRed'] = 1;
        }

        $creditInstallments = array_values(array_filter(
            Arr::wrap($this->creditInstallment),
            fn (CreditInst $inst) => $inst !== CreditInst::NONE,
        ));

        if ($creditInstallments !== []) {
            $tradeData['InstFlag'] = collect($creditInstallments)
                ->map(fn (CreditInst $inst) => $inst->value)
                ->join(',');
        }
        if ($this->webAtm) {
            $tradeData['WEBATM'] = 1;
        }
        if ($this->atmTransfer) {
            $tradeData['VACC'] = 1;
        }
        $banks = Arr::wrap($this->bank);
        if ($banks !== [] && ! in_array(AtmBank::ALL, $banks, true)) {
            $tradeData['BankType'] = implode(',', array_column($banks, 'value'));
        }
        if ($this->nationalTravelCard) {
            $tradeData['NTCB'] = 1;
            $tradeData['NTCBLocate'] = $this->nationalTravelCardLocate?->value;
            $tradeData['NTCBStartDate'] = $this->nationalTravelCardStartDate;
            $tradeData['NTCBEndDate'] = $this->nationalTravelCardEndDate;
        }

        // 電子支付和其他支付方式
        if ($this->applePay) {
            $tradeData['APPLEPAY'] = 1;
        }
        if ($this->googlePay) {
            $tradeData['ANDROIDPAY'] = 1;
        }
        if ($this->samsungPay) {
            $tradeData['SAMSUNGPAY'] = 1;
        }
        if ($this->linePay) {
            $tradeData['LINEPAY'] = 1;
            if ($this->linePayImageUrl !== null) {
                $tradeData['ImageUrl'] = $this->linePayImageUrl;
            }
        }
        if ($this->twqr) {
            $tradeData['TWQR'] = 1;
            $tradeData['TWQR_LifeTime'] = $this->twqrLifetime;
        }
        if ($this->unionPay) {
            $tradeData['UNIONPAY'] = 1;
        }
        if ($this->americanExpress) {
            $tradeData['CREDITAE'] = 1;
        }
        if ($this->esunWallet) {
            $tradeData['ESUNWALLET'] = 1;
        }
        if ($this->taiwanPay) {
            $tradeData['TAIWANPAY'] = 1;
        }
        if ($this->bitoPay) {
            $tradeData['BITOPAY'] = 1;
        }
        if ($this->ezPayWeChat) {
            $tradeData['EZPWECHAT'] = 1;
        }
        if ($this->ezPayAlipay) {
            $tradeData['EZPALIPAY'] = 1;
        }

        // 超商代碼繳費與條碼繳費
        if ($this->cvsCode) {
            $tradeData['CVS'] = 1;
        }
        if ($this->barcode) {
            $tradeData['BARCODE'] = 1;
        }

        // BNPL 先買後付
        if ($this->aftee) {
            $installments = Arr::wrap($this->afteeInstallment);
            if ($installments !== [] && ! in_array(AfteeInst::NONE, $installments, true)) {
                $tradeData['AFTEE'] = 2;
                $tradeData['AFTEE_Inst'] = implode(',', array_column($installments, 'value'));
            } else {
                $tradeData['AFTEE'] = 1;
            }

            if ($this->afteeExpireTime !== null) {
                $tradeData['AFTEE_ExpireTime'] = $this->afteeExpireTime instanceof DateTimeInterface
                    ? $this->afteeExpireTime->format('Y-m-d H:i:s')
                    : Carbon::now()->addMinutes($this->afteeExpireTime)->format('Y-m-d H:i:s');
            }
        }

        // 訂單細項
        if ($this->items !== []) {
            $tradeData['OrderDetail'] = json_encode(
                $this->items,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
            );
        }

        return [
            'MerchantID' => $this->merchantId,
            'TradeInfo' => array_filter($tradeData, fn ($value) => ! is_null($value)),
            'TradeSha' => '',
            'Version' => $this->version,
        ];
    }

    private function validateOrderDetail(): void
    {
        if ($this->items === []) {
            if ($this->aftee || $this->oppay instanceof OppayFeePayer) {
                throw new InvalidArgumentException('啟用 AFTEE 或大哥付你分期時必須提供訂單細項（OrderDetail）。');
            }

            return;
        }

        $total = 0;
        $orderNos = [];
        foreach ($this->items as $item) {
            $orderNo = $item['ItemOrderNo'];
            if (isset($orderNos[$orderNo])) {
                throw new InvalidArgumentException('訂單品項編號（ItemOrderNo）不可重複。');
            }

            $orderNos[$orderNo] = true;
            $total += $item['ItemAmt'];
        }

        if ($total !== $this->amount) {
            throw new InvalidArgumentException('訂單品項金額總和必須等於訂單金額（Amt）。');
        }
    }
}
