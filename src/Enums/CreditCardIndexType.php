<?php

namespace Ycs77\NewebPay\Enums;

enum CreditCardIndexType: int
{
    /** 商店訂單編號 */
    case MERCHANT_ORDER_NO = 1;

    /** 藍新金流交易序號 */
    case TRADE_NO = 2;
}
