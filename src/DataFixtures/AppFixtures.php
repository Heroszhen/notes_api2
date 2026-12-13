<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Factory\ActressFactory;
use App\Factory\Blog\ArticleFactory as BlogArticleFactory;
use App\Factory\Blog\CategoryFactory as BlogCategoryFactory;
use App\Factory\CategoryFactory;
use App\Factory\DocumentFactory;
use App\Factory\UserFactory;
use App\Factory\VideoFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class AppFixtures extends Fixture
{
    public function __construct(
        #[Autowire(env: 'FIXTURE_USER_EMAIL')] private readonly string $fixtureUserEmail,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        UserFactory::createOne([
            'email' => $this->fixtureUserEmail,
            'roles' => ['ROLE_USER', 'ROLE_ADMIN'],
        ]);
        UserFactory::createMany(5);

        DocumentFactory::createMany(30);
        CategoryFactory::createMany(30);
        ActressFactory::createMany(5);
        VideoFactory::createMany(5, fn () => [
            'actress' => ActressFactory::random(),
        ]);

        BlogCategoryFactory::createMany(3);
        BlogArticleFactory::createMany(400, fn () => [
            'category' => BlogCategoryFactory::random(),
        ]);
    }
}
