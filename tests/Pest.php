<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');

pest()->afterEach(function () {
    Carbon::setTestNow();
})->in('Unit');
