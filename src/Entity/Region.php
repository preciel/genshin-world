<?php

namespace App\Entity;

use App\Repository\RegionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: RegionRepository::class)]
#[ORM\Index(columns: ['slug'])]
#[UniqueEntity(fields: ['name'], message: 'There is already an region with this name')]
#[UniqueEntity(fields: ['slug'], message: 'There is already an region with this slug')]
class Region {
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', options: ['unsigned' => true])]
    private ?int $id;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'subRegions')]
    private ?Region $parentRegion;

    #[ORM\OneToMany(mappedBy: 'parentRegion', targetEntity: self::class)]
    private Collection $subRegions;

    #[ORM\Column(type: 'string', length: 50, unique: true)]
    private ?string $name;

    #[ORM\Column(type: 'string', length: 50, unique: true)]
    private ?string $slug;

    #[ORM\Column(type: 'boolean', options: ['default' => 0])]
    private ?bool $isAlias;

    #[ORM\Column(type: 'json', length: 20, nullable: true)]
    private ?string $anchor;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description;

    #[ORM\Column(type: 'string', length: 50)]
    private ?string $icon;

    #[ORM\Column(type: 'tinyint', options: ['default' => 0, 'unsigned' => true])]
    private ?int $gridHeight;

    #[ORM\Column(type: 'tinyint', options: ['default' => 0, 'unsigned' => true])]
    private ?int $gridWidth;

    #[ORM\Column(type: 'string', length: 50)]
    private ?string $mapBackground;

    #[ORM\Column(type: 'float')]
    private ?float $version;

    #[ORM\Column(type: 'smallint', options: ['default' => 65535, 'unsigned' => true])]
    private ?int $sortOrder;

    #[ORM\Column(type: 'boolean', options: ['default' => 1])]
    private int $isActive;

    #[ORM\ManyToMany(targetEntity: Worldmark::class, mappedBy: 'regions')]
    private Collection $worldmarks;

    public function __construct() {
        $this->id = null;
        $this->mapBackground = null;
        $this->worldmarks = new ArrayCollection();
        $this->subRegions = new ArrayCollection();
        $this->isAlias = 0;
        $this->isActive = 1;
    }

    public function __toString(): string {
        return $this->getName();
    }

    public function getId(): ?int {
        return $this->id;
    }

    public function getParentRegion(): ?self {
        return $this->parentRegion;
    }

    public function setParentRegion(?self $parentRegion): self {
        $this->parentRegion = $parentRegion;

        return $this;
    }

    public function getSubRegions(): Collection {
        return $this->subRegions;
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

    public function getIsAlias(): ?bool {
        return $this->isAlias;
    }

    public function setIsAlias(bool $isAlias): self {
        $this->isAlias = $isAlias;

        return $this;
    }

    public function getAnchor(): ?string {
        return $this->anchor;
    }

    public function setAnchor(?string $anchor): self {
        $this->anchor = $anchor;

        return $this;
    }

    public function getDescription(): ?string {
        return $this->description;
    }

    public function setDescription(?string $description): self {
        $this->description = $description;

        return $this;
    }

    public function getIcon(): ?string {
        return $this->icon;
    }

    public function setIcon(string $icon): self {
        $this->icon=$icon;

        return $this;
    }

    public function getGridHeight(): ?int {
        return $this->gridHeight;
    }

    public function setGridHeight(int $gridHeight): self {
        $this->gridHeight=$gridHeight;

        return $this;
    }

    public function getGridWidth(): ?int {
        return $this->gridWidth;
    }

    public function setGridWidth(int $gridWidth): self {
        $this->gridWidth=$gridWidth;

        return $this;
    }

    public function getMapBackground(): ?string {
        return $this->mapBackground;
    }

    public function setMapBackground(string $mapBackground): self {
        $this->mapBackground=$mapBackground;

        return $this;
    }

    public function getVersion(): ?float {
        return $this->version;
    }

    public function setVersion(float $version): self {
        $this->version=$version;

        return $this;
    }

    public function getSortOrder(): ?int {
        return $this->sortOrder;
    }

    public function setSortOrder(int $sortOrder): self {
        $this->sortOrder=$sortOrder;

        return $this;
    }

    public function getIsActive(): bool {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self {
        $this->isActive=$isActive;

        return $this;
    }

    public function getWorldmarks(): Collection {
        return $this->worldmarks;
    }

    public function addWorldmark(Worldmark $worldmark): self {
        if(!$this->worldmarks->contains($worldmark)) {
            $this->worldmarks[]=$worldmark;
        }

        return $this;
    }

    public function removeWorldmark(Worldmark $worldmark): self {
        $this->worldmarks->removeElement($worldmark);

        return $this;
    }
}
