<?php

namespace Ycs77\NewebPay\Enums;

enum BNPLCaptureMode: int
{
    /** 依商店後台設定 */
    case DEFAULT = 0;

    /** 自動請款 */
    case AUTO = 1;

    /** 手動請款 */
    case MANUAL = 2;
}
