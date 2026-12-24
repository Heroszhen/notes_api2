<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\PartialSearchFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use App\Repository\ActressPhotoRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    order: ['createdAt' => 'DESC'],
    security: "is_granted('ROLE_USER')",
    parameters: [
        'search[:property]' => new QueryParameter(
            properties: ['actress.name'],
            filter: new PartialSearchFilter(),
        ),
    ],
)]
#[GetCollection(
    uriTemplate: '/actress_photos',
    name: 'actress_photos_public',
    security: "is_granted('ROLE_USER')",
    normalizationContext: ['groups' => ['default', 'actress_photo:read']],
)]
#[GetCollection(
    uriTemplate: '/admin/actress_photos',
    name: 'actress_photos_admin',
    security: "is_granted('ROLE_ADMIN')",
    normalizationContext: ['groups' => ['default', 'actress_photo:read']],
)]
#[ORM\Entity(repositoryClass: ActressPhotoRepository::class)]
class ActressPhoto extends AbstractEntity
{
    #[ORM\ManyToOne(inversedBy: 'images')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotBlank]
    #[Groups(['actress_photo:read'])]
    private ?Actress $actress = null;

    #[ORM\Column]
    private bool $visible = true;

    #[ORM\OneToOne(cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['actress:detail', 'actress_photo:read'])]
    private MediaObject $photo;

    public function getActress(): ?Actress
    {
        return $this->actress;
    }

    public function setActress(?Actress $actress): static
    {
        $this->actress = $actress;

        return $this;
    }

    public function getVisible(): bool
    {
        return $this->visible;
    }

    public function setVisible(bool $visible): static
    {
        $this->visible = $visible;

        return $this;
    }

    public function getPhoto(): MediaObject
    {
        return $this->photo;
    }

    public function setPhoto(MediaObject $photo): static
    {
        $this->photo = $photo;

        return $this;
    }
}
