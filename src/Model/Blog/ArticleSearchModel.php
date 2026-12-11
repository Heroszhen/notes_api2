<?php

declare(strict_types=1);

namespace App\Model\Blog;

use App\Model\SearchBarModel;

final class ArticleSearchModel extends SearchBarModel
{
    private array $categories = [];

    public function getCategories(): array
    {
        return $this->categories;
    }

    public function setCategories(array $categories): static
    {
        $this->categories = $categories;

        return $this;
    }
}
