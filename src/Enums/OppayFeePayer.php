<?php

namespace Ycs77\NewebPay\Enums;

enum OppayFeePayer: int
{
    /** 消費者負擔手續費 */
    case CONSUMER = 1;

    /** 商店負擔手續費 */
    case MERCHANT = 2;
}
