<?php

namespace App\Entity;

use App\Repository\ItemRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[ORM\Entity(repositoryClass: ItemRepository::class)]
#[ORM\Index(columns: ['slug'])]
#[UniqueEntity(fields: ['slug'], message: 'There is already an item with this slug')]
class Item {
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', options: ['unsigned' => true])]
    private $id;

    #[ORM\ManyToOne(targetEntity: ItemCategory::class)]
    #[ORM\JoinColumn(nullable: false)]
    private $category;

    #[ORM\Column(type: 'string', length: 60)]
    private $name;

    #[ORM\Column(type: 'string', length: 60, unique: true)]
    private $slug;

    #[ORM\Column(type: 'text', nullable: true)]
    private $description;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private $icon;

    #[ORM\Column(type: 'float')]
    private $version;

    public function __toString(): string {
        return $this->getName();
    }

    public function getId(): ?int {
        return $this->id;
    }

    public function getCategory(): ItemCategory {
        return $this->category;
    }

    public function setCategory(ItemCategory $category): self {
        $this->category = $category;

        return $this;
    }

    public function getName(): ?string {
        return $this->name;
    }

    public function setName(string $name): self {
        $this->name = $name;

        return $this;
    }

    public function getSlug(): ?string {
        return $this->slug;
    }

    public function setSlug(string $slug): self {
        $this->slug = $slug;

        return $this;
    }

    public function getDescription(): ?string {
        return $this->description;
    }

    public function setDescription(?string $description): self {
        $this->description = $description;

        return $this;
    }


    public function getIcon(): string|UploadedFile|null {
        return $this->icon;
    }

    public function setIcon(string|UploadedFile|null $icon): self {
        $this->icon = $icon;

        return $this;
    }

    public function getVersion(): ?float {
        return $this->version;
    }

    public function setVersion(float $version): self {
        $this->version = $version;

        return $this;
    }
}
