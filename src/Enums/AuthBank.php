<?php

namespace Ycs77\NewebPay\Enums;

enum AuthBank: string
{
    /** 玉山銀行 */
    case ESUN = 'Esun';

    /** 台新銀行 */
    case TAISHIN = 'Taishin';

    /** 中國信託銀行 */
    case CTBC = 'CTBC';

    /** 聯合信用卡中心 */
    case NCCC = 'NCCC';

    /** 國泰世華銀行 */
    case CATHAY_BK = 'CathayBK';

    /** 花旗銀行 */
    case CITIBANK = 'Citibank';

    /** 聯邦銀行 */
    case UBOT = 'UBOT';

    /** 新光銀行 */
    case SK_BANK = 'SKBank';

    /** 富邦銀行 */
    case FUBON = 'Fubon';

    /** 第一銀行 */
    case FIRST_BANK = 'FirstBank';

    /** 連線商業銀行 */
    case LINE_BANK = 'LINEBank';

    /** 永豐銀行 */
    case SINOPAC = 'SinoPac';

    /** 凱基銀行 */
    case KGI = 'KGI';

    /** LINE Pay */
    case LINEPAY = 'Linepay';

    /** 簡單行動支付 */
    case EZPAY = 'EZPAY';

    public function label(): string
    {
        return match ($this) {
            self::ESUN => '玉山銀行',
            self::TAISHIN => '台新銀行',
            self::CTBC => '中國信託銀行',
            self::NCCC => '聯合信用卡中心',
            self::CATHAY_BK => '國泰世華銀行',
            self::CITIBANK => '花旗銀行',
            self::UBOT => '聯邦銀行',
            self::SK_BANK => '新光銀行',
            self::FUBON => '富邦銀行',
            self::FIRST_BANK => '第一銀行',
            self::LINE_BANK => '連線商業銀行',
            self::SINOPAC => '永豐銀行',
            self::KGI => '凱基銀行',
            self::LINEPAY => 'LINE Pay',
            self::EZPAY => '簡單行動支付',
        };
    }
}
