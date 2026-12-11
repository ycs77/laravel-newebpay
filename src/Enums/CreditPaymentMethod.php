<?php

namespace Ycs77\NewebPay\Enums;

enum CreditPaymentMethod: string
{
    /** 台灣發卡機構核發之信用卡 */
    case CREDIT = 'CREDIT';

    /** 國外發卡機構核發之卡 */
    case FOREIGN = 'FOREIGN';

    /** 銀聯卡 */
    case UNIONPAY = 'UNIONPAY';

    /** ApplePay */
    case APPLEPAY = 'APPLEPAY';

    /** GooglePay */
    case GOOGLEPAY = 'GOOGLEPAY';

    /** SamsungPay */
    case SAMSUNGPAY = 'SAMSUNGPAY';

    /** 動態貨幣轉換 */
    case DCC = 'DCC';

    /** 國民旅遊卡 */
    case NTCB = 'NTCB';

    public function label(): string
    {
        return match ($this) {
            self::CREDIT => '台灣發卡機構核發之信用卡',
            self::FOREIGN => '國外發卡機構核發之卡',
            self::UNIONPAY => '銀聯卡',
            self::APPLEPAY => 'ApplePay',
            self::GOOGLEPAY => 'GooglePay',
            self::SAMSUNGPAY => 'SamsungPay',
            self::DCC => '動態貨幣轉換',
            self::NTCB => '國民旅遊卡',
        };
    }
}
