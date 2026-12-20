<?php

namespace Ycs77\NewebPay\Enums;

enum AfteeInst: int
{
    /** 不啟用分期 */
    case NONE = 0;

    /** 啟用全部分期 */
    case ALL = 1;

    /** 分 3 期 */
    case P3 = 3;

    /** 分 6 期 */
    case P6 = 6;

    /** 分 9 期 */
    case P9 = 9;

    /** 分 12 期 */
    case P12 = 12;

    /** 分 15 期 */
    case P15 = 15;

    /** 分 18 期 */
    case P18 = 18;

    /** 分 21 期 */
    case P21 = 21;

    /** 分 24 期 */
    case P24 = 24;
}
