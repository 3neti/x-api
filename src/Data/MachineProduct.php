<?php

declare(strict_types=1);

namespace LBHurtado\XApi\Data;

final readonly class MachineProduct
{
    public function __construct(
        public string $deviceNo,
        public string $environment,
        public string $merchantNo,
        public string $productId,
        public string $productName,
        public int $amountMinor,
        public string $partnerClientId,
    ) {}
}
