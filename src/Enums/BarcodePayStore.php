<?php

namespace Ycs77\NewebPay\Enums;

enum BarcodePayStore: string
{
    /** 7-11 */
    case SEVEN = 'SEVEN';

    /** 全家 */
    case FAMILY = 'FAMILY';

    /** OK */
    case OK = 'OK';

    /** 萊爾富 */
    case HILIFE = 'HILIFE';

    public function label(): string
    {
        return match ($this) {
            self::SEVEN => '7-11',
            self::FAMILY => '全家',
            self::OK => 'OK',
            self::HILIFE => '萊爾富',
        };
    }
}
