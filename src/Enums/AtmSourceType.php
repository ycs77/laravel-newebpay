<?php

namespace Ycs77\NewebPay\Enums;

enum AtmSourceType: int
{
    /** 不顯示匯款帳號欄位。 */
    case NONE = 0;

    /** 僅支援凱基銀行，付款人不可修改指定的匯款銀行代碼與帳號。 */
    case KGI_FIXED = 1;

    /** 僅支援凱基銀行，匯款銀行代碼與帳號皆必填，付款人可修改。 */
    case KGI_EDITABLE = 2;

    /** 支援台銀、華南與凱基，僅在選擇凱基時顯示指定的匯款銀行代碼與帳號，付款人不可修改。 */
    case ALL_FIXED = 3;

    /** 支援台銀、華南與凱基，僅在選擇凱基時顯示匯款銀行代碼與帳號，付款人可修改。 */
    case ALL_EDITABLE = 4;
}
