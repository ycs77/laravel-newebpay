<?php

namespace Ycs77\NewebPay\Enums;

enum ItemType: int
{
    /** 一般商品 */
    case PRODUCT = 1;

    /** 票券 */
    case TICKET = 2;

    /** 儲值金 */
    case STORED_VALUE = 3;

    /** 折扣 */
    case DISCOUNT = 4;
}
