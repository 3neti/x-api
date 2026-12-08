<?php

declare(strict_types=1);

namespace LBHurtado\XApi\Contracts;

use LBHurtado\XApi\Data\MachineProduct;

interface MachineRegistry
{
    public function findProduct(string $environment, string $deviceNo, string $productId): ?MachineProduct;
}
