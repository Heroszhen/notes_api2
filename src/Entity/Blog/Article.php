<?php

declare(strict_types=1);

namespace App\Entity\Blog;

use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Doctrine\Orm\Filter\PartialSearchFilter;
use ApiPlatform\Doctrine\Orm\Filter\SortFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Entity\AbstractEntity;
use App\Repository\Blog\ArticleRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    order: ['createdAt' => 'DESC'],
    parameters: [
        'search[:property]' => new QueryParameter(
            properties: ['title', 'category.id', 'category.name'],
            filter: new PartialSearchFilter(),
        ),
        'categories[]' => new QueryParameter(
            property: 'category.id',
            filter: new ExactFilter(),
        ),
        'order[createdAt]' => new QueryParameter(
            property: 'createdAt',
            filter: new SortFilter(),
        ),
    ],
)]
#[GetCollection(
    uriTemplate: '/blog/articles',
    normalizationContext: ['groups' => ['default', 'article:list', 'date:read']],
)]
#[Get(
    uriTemplate: '/blog/articles/{id}',
    requirements: ['id' => Requirement::UUID],
    normalizationContext: ['groups' => ['default', 'article:read', 'article:write', 'date:read']],
)]
#[Post(
    uriTemplate: '/blog/articles',
    security: "is_granted('ROLE_ADMIN')",
    normalizationContext: ['groups' => ['default', 'article:list']],
    denormalizationContext: ['groups' => ['article:write']],
)]
#[Patch(
    uriTemplate: '/blog/articles/{id}',
    requirements: ['id' => Requirement::UUID],
    security: "is_granted('ROLE_ADMIN')",
    normalizationContext: ['groups' => ['default', 'article:list']],
    denormalizationContext: ['groups' => ['article:write']],
)]
#[Delete(
    uriTemplate: '/blog/articles/{id}',
    requirements: ['id' => Requirement::UUID],
    security: "is_granted('ROLE_ADMIN')",
)]
#[ORM\Table(name: 'blog_article')]
#[ORM\Entity(repositoryClass: ArticleRepository::class)]
class Article extends AbstractEntity
{
    #[ORM\ManyToOne(inversedBy: 'articles')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['article:write'])]
    private ?Category $category = null;

    #[Groups(['article:list', 'article:write'])]
    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    #[Groups(['article:write'])]
    private ?string $content = null;

    #[Groups(['article:list', 'article:write'])]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Url(protocols: ['http', 'https'], requireTld: true)]
    private ?string $link = null;

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function getLink(): ?string
    {
        return $this->link;
    }

    public function setLink(?string $link): static
    {
        $this->link = $link;

        return $this;
    }
}
