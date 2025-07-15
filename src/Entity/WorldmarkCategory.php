<?php

namespace App\Entity;

use App\Repository\WorldmarkCategoryRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: WorldmarkCategoryRepository::class)]
#[ORM\Index(columns: ['slug'])]
#[UniqueEntity(fields: ['name'], message: 'There is already a worldmark category with this name')]
#[UniqueEntity(fields: ['slug'], message: 'There is already a worldmark category with this slug')]
class WorldmarkCategory {
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', options: ['unsigned' => true])]
    private $id;

    #[ORM\Column(type: 'string', length: 50, unique: true)]
    private $name;

    #[ORM\Column(type: 'string', length: 50, unique: true)]
    private $slug;

    #[ORM\Column(type: 'smallint', options: ['default' => 65535, 'unsigned' => true])]
    private $sortOrder;

    public function __toString(): string {
        return $this->getName();
    }

    public function getId(): ?int {
        return $this->id;
    }

    public function getName(): ?string {
        return $this->name;
    }

    public function setName(string $name): self {
        $this->name=$name;

        return $this;
    }

    public function getSlug(): ?string {
        return $this->slug;
    }

    public function setSlug(string $slug): self {
        $this->slug=$slug;

        return $this;
    }

    public function getSortOrder(): ?int {
        return $this->sortOrder;
    }

    public function setSortOrder(int $sortOrder): self {
        $this->sortOrder=$sortOrder;

        return $this;
    }
}
