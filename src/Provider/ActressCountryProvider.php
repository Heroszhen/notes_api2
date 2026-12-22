<?php

declare(strict_types=1);

namespace App\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Repository\ActressRepository;

final class ActressCountryProvider implements ProviderInterface
{
    public function __construct(
        private readonly ActressRepository $actressRepository,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return $this->actressRepository->findCountries();
    }
}
