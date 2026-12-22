<?php

namespace Ycs77\NewebPay\Results\Concerns;

trait HasUid
{
    /**
     * 藍新金流商店代號
     */
    public function uid(): string
    {
        return $this->data['UID'];
    }
}
