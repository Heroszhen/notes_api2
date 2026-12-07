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

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        UserFactory::createOne([
            'email' => 'abc@gmail.com',
            'roles' => ['ROLE_USER', 'ROLE_ADMIN'],
        ]);
        UserFactory::createMany(5);

        DocumentFactory::createMany(30);
        CategoryFactory::createMany(30);
        ActressFactory::createMany(5);
        VideoFactory::createMany(5, fn () => [
            'actress' => ActressFactory::random(),
        ]);

        BlogCategoryFactory::createMany(10);
        BlogArticleFactory::createMany(100, fn () => [
            'category' => BlogCategoryFactory::random(),
        ]);
    }
}
