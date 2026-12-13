<?php

declare(strict_types=1);

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\ActressPhoto;
use Doctrine\ORM\QueryBuilder;

final class VisibleActressPhotoExtension implements QueryCollectionExtensionInterface
{
    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        if (ActressPhoto::class === $resourceClass && 'actress_photos_public' === $operation?->getName()) {
            $queryBuilder->andWhere($queryBuilder->getRootAliases()[0].'.visible = true');
        }
    }
}
