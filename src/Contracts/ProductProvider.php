<?php

namespace Fenixthelord\FacebookAutomation\Contracts;

use Fenixthelord\FacebookAutomation\Data\ProductData;

interface ProductProvider
{
    public function find(string|int $id): ?ProductData;

    public function select(?string $forcedId = null): ?ProductData;
}
