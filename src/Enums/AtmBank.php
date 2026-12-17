<?php

namespace Ycs77\NewebPay\Enums;

enum AtmBank: string
{
    /** 支援所有指定銀行 */
    case ALL = 'all';

    /** 台灣銀行 */
    case BOT = 'BOT';

    /** 華南銀行 */
    case HNCB = 'HNCB';

    /** 凱基銀行 (僅支援 ATM 轉帳) */
    case KGI = 'KGI';
}
