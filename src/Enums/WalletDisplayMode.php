<?php

namespace Ycs77\NewebPay\Enums;

enum WalletDisplayMode: int
{
    /** 依裝置自動選擇支付方式 */
    case AUTO = 0;

    /** 固定顯示 QR Code */
    case QR_CODE = 1;
}
