<?php

namespace Ycs77\NewebPay\Enums;

enum PaymentType: string
{
    /** 信用卡付款 */
    case CREDIT = 'CREDIT';

    /** 銀行 ATM 轉帳付款 */
    case VACC = 'VACC';

    /** 網路銀行轉帳付款 */
    case WEBATM = 'WEBATM';

    /** 超商條碼繳費 */
    case BARCODE = 'BARCODE';

    /** 超商代碼繳費 */
    case CVS = 'CVS';

    /** LINE Pay 付款 */
    case LINEPAY = 'LINEPAY';

    /** 玉山 Wallet */
    case ESUNWALLET = 'ESUNWALLET';

    /** 台灣 Pay */
    case TAIWANPAY = 'TAIWANPAY';

    /** 超商取貨付款 */
    case CVSCOM = 'CVSCOM';

    /** AFTEE 先享後付 */
    case AFTEE = 'AFTEE';

    /** 大哥付你分期 */
    case OPPAY = 'OPPAY';

    /** BitoPro */
    case BITOPRO = 'BITOPRO';

    /** TWQR */
    case TWQR = 'TWQR';

    /** 支付寶 */
    case EZPALIPAY = 'EZPALIPAY';

    /** 微信支付 */
    case EZPWECHAT = 'EZPWECHAT';

    public function label(): string
    {
        return match ($this) {
            self::CREDIT => '信用卡付款',
            self::VACC => '銀行 ATM 轉帳付款',
            self::WEBATM => '網路銀行轉帳付款',
            self::BARCODE => '超商條碼繳費',
            self::CVS => '超商代碼繳費',
            self::LINEPAY => 'LINE Pay 付款',
            self::ESUNWALLET => '玉山 Wallet',
            self::TAIWANPAY => '台灣 Pay',
            self::CVSCOM => '超商取貨付款',
            self::AFTEE => 'AFTEE 先享後付',
            self::OPPAY => '大哥付你分期',
            self::BITOPRO => 'BitoPro',
            self::TWQR => 'TWQR',
            self::EZPALIPAY => '支付寶',
            self::EZPWECHAT => '微信支付',
        };
    }
}
