<?php

declare(strict_types=1);

namespace App\Repository\Blog;

use App\Entity\Blog\Article;
use App\Model\Blog\ArticleSearchModel;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Article>
 */
class ArticleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Article::class);
    }

    public function findBySearchForm(?ArticleSearchModel $model = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('article')
            ->leftJoin('article.category', 'category')
            ->orderBy('article.createdAt', 'DESC');

        if (null === $model) {
            return $qb;
        }

        if (!empty($model->getKeywords())) {
            $qb
                ->andWhere('article.title LIKE :title')
                ->setParameter('title', "%{$model->getKeywords()}%");
        }

        if (!empty($model->getCategories())) {
            $qb
                ->andWhere('category.id IN (:categories)')
                ->setParameter('categories', $model->getCategories());
        }

        return $qb;
    }
}
