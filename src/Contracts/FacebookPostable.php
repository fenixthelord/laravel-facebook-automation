<?php

namespace Fenixthelord\FacebookAutomation\Contracts;

use Fenixthelord\FacebookAutomation\Data\ProductData;

interface FacebookPostable
{
    public function toFacebookAutomationProductData(): ProductData;
}
