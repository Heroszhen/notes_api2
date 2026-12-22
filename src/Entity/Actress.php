<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Doctrine\Orm\Filter\PartialSearchFilter;
use ApiPlatform\Doctrine\Orm\Filter\SortFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use App\Dto\ActressDetailOutput;
use App\Provider\ActressCountryProvider;
use App\Provider\ActressDetailProvider;
use App\Repository\ActressRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    security: "is_granted('ROLE_USER')",
)]
#[GetCollection(
    uriTemplate: '/actresses/country',
    name: 'actresses_country',
    provider: ActressCountryProvider::class,
)]
#[GetCollection(
    uriTemplate: '/actresses/name',
    name: 'actresses_name',
    paginationEnabled: false,
    normalizationContext: ['groups' => ['default', 'actress:name']],
    order: ['name' => 'ASC']
)]
#[GetCollection(
    uriTemplate: '/actresses/list',
    name: 'actresses_list',
    paginationEnabled: true,
    normalizationContext: ['groups' => ['default', 'actress:list']],
    order: ['createdAt' => 'DESC'],
    parameters: [
        'search[:property]' => new QueryParameter(
            properties: ['name'],
            filter: new PartialSearchFilter(),
        ),
        'country' => new QueryParameter(
            filter: new ExactFilter(),
            property: 'country',
        ),
        'order[name]' => new QueryParameter(
            filter: new SortFilter(),
            property: 'name',
        ),
    ],
)]
#[Get(
    provider: ActressDetailProvider::class,
    output: ActressDetailOutput::class,
    normalizationContext: ['groups' => ['default', 'actress:detail']],
)]
#[ORM\Entity(repositoryClass: ActressRepository::class)]
#[UniqueEntity('name')]
class Actress extends AbstractEntity
{
    #[ORM\Column(length: 255, unique: true)]
    #[Assert\NotBlank]
    #[Groups(['video:o', 'actress:name', 'actress:list', 'actress:detail', 'actress_photo:read'])]
    private ?string $name = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[Groups(['actress:detail'])]
    private ?string $country = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['actress:detail'])]
    private ?\DateTimeImmutable $birthday = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['actress:detail'])]
    private ?string $description = null;

    #[ORM\ManyToOne]
    #[Groups(['video:o', 'actress:list', 'actress:detail'])]
    private ?MediaObject $photo = null;

    /**
     * @var Collection<int, ActressPhoto>
     */
    #[ORM\OneToMany(targetEntity: ActressPhoto::class, mappedBy: 'actress', orphanRemoval: true)]
    #[Groups(['actress:detail'])]
    #[ORM\OrderBy(['createdAt' => 'DESC'])]
    private Collection $images;

    /**
     * @var Collection<int, Video>
     */
    #[ORM\OneToMany(targetEntity: Video::class, mappedBy: 'actress')]
    #[Groups(['actress:detail'])]
    #[ORM\OrderBy(['createdAt' => 'DESC'])]
    private Collection $videos;

    public function __construct()
    {
        $this->images = new ArrayCollection();
        $this->videos = new ArrayCollection();
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getCountry(): ?string
    {
        return $this->country;
    }

    public function setCountry(string $country): static
    {
        $this->country = $country;

        return $this;
    }

    public function getBirthday(): ?\DateTimeImmutable
    {
        return $this->birthday;
    }

    public function setBirthday(?\DateTimeImmutable $birthday): static
    {
        $this->birthday = $birthday;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPhoto(): ?MediaObject
    {
        return $this->photo;
    }

    public function setPhoto(?MediaObject $photo): static
    {
        $this->photo = $photo;

        return $this;
    }

    /**
     * @return Collection<int, ActressPhoto>
     */
    public function getImages(): Collection
    {
        return $this->images;
    }

    public function addImage(ActressPhoto $image): static
    {
        if (!$this->images->contains($image)) {
            $this->images->add($image);
            $image->setActress($this);
        }

        return $this;
    }

    public function removeImage(ActressPhoto $image): static
    {
        if ($this->images->removeElement($image)) {
            // set the owning side to null (unless already changed)
            if ($image->getActress() === $this) {
                $image->setActress(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Video>
     */
    public function getVideos(): Collection
    {
        return $this->videos;
    }

    public function addVideo(Video $video): static
    {
        if (!$this->videos->contains($video)) {
            $this->videos->add($video);
            $video->setActress($this);
        }

        return $this;
    }

    public function removeVideo(Video $video): static
    {
        if ($this->videos->removeElement($video)) {
            // set the owning side to null (unless already changed)
            if ($video->getActress() === $this) {
                $video->setActress(null);
            }
        }

        return $this;
    }
}
