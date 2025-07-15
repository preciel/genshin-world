<?php

namespace App\Entity;

use App\Repository\NodeRepository;
use DateTime;
use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[ORM\Entity(repositoryClass: NodeRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Node {
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', options: ['unsigned' => true])]
    private ?int $id;

    #[ORM\ManyToOne(targetEntity: Grid::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Grid $grid;

    #[ORM\ManyToOne(targetEntity: Worldmark::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Worldmark $worldmark;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description;

    #[ORM\Column(type: 'tinyint', options: ['default' => 1])]
    private int $quantity;

    #[ORM\Column(type: 'smallint', options: ['default' => 0, 'unsigned' => true])]
    private ?int $primogem;

    #[ORM\Column(type: 'json')]
    private array $coordinate;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private string|UploadedFile|null $screenshotA;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private string|UploadedFile|null $screenshotB;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private string|UploadedFile|null $screenshotC;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private string|UploadedFile|null $screenshotD;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private string|UploadedFile|null $screenshotE;

    #[ORM\Column(type: 'datetime')]
    private ?DateTimeInterface $modifiedAt;

    #[ORM\Column(type: 'float')]
    private ?float $version;

    #[ORM\Column(type: 'boolean')]
    private bool $isDeleted;

    public function __construct() {
        $this->id = null;
        $this->description = null;
        $this->quantity = 1;
        $this->primogem = 0;
        $this->coordinate = array(
            'x' => 50,
            'y' => 50,
        );
        $this->screenshotA = null;
        $this->screenshotB = null;
        $this->screenshotC = null;
        $this->screenshotD = null;
        $this->screenshotE = null;
        $this->version = null;
        $this->isDeleted = false;
    }

    #[ORM\PrePersist]
    #[ORM\PreUpdate]
    public function updateLifecycle() {
        $this->setModifiedAt(new DateTime());
    }

    public function getId(): ?int {
        return $this->id;
    }

    public function getGrid(): ?Grid {
        return $this->grid;
    }

    public function setGrid(?Grid $grid): self {
        $this->grid = $grid;

        return $this;
    }

    public function getWorldmark(): ?Worldmark {
        return $this->worldmark;
    }

    public function setWorldmark(?Worldmark $worldmark): self {
        $this->worldmark = $worldmark;

        return $this;
    }

    public function getDescription(): ?string {
        return $this->description;
    }

    public function setDescription(?string $description): self {
        $this->description = $description;

        return $this;
    }

    public function getQuantity(): int {
        return $this->quantity;
    }

    public function setQuantity($quantity): self {
        $this->quantity = $quantity;

        return $this;
    }

    public function getPrimogem(): int {
        return $this->primogem;
    }

    public function setPrimogem($primogem): self {
        $this->primogem = $primogem;

        return $this;
    }

    public function getCoordinate(): array {
        return $this->coordinate;
    }

    public function setCoordinate(array $coordinate): self {
        $this->coordinate = $coordinate;

        return $this;
    }

    public function getScreenshotA(): string|UploadedFile|null {
        return $this->screenshotA;
    }

    public function setScreenshotA(string|UploadedFile|null $screenshotA): self {
        $this->screenshotA = $screenshotA;

        return $this;
    }

    public function getScreenshotB(): string|UploadedFile|null {
        return $this->screenshotB;
    }

    public function setScreenshotB(string|UploadedFile|null $screenshotB): self {
        $this->screenshotB = $screenshotB;

        return $this;
    }

    public function getScreenshotC(): string|UploadedFile|null {
        return $this->screenshotC;
    }

    public function setScreenshotC(string|UploadedFile|null $screenshotC): self {
        $this->screenshotC = $screenshotC;

        return $this;
    }

    public function getScreenshotD(): string|UploadedFile|null {
        return $this->screenshotD;
    }

    public function setScreenshotD(string|UploadedFile|null $screenshotD): self {
        $this->screenshotD = $screenshotD;

        return $this;
    }

    public function getScreenshotE(): string|UploadedFile|null {
        return $this->screenshotE;
    }

    public function setScreenshotE(string|UploadedFile|null $screenshotE): self {
        $this->screenshotE = $screenshotE;

        return $this;
    }

    public function getModifiedAt(): ?DateTimeInterface {
        return $this->modifiedAt;
    }

    public function setModifiedAt(DateTimeInterface $modifiedAt): self {
        $this->modifiedAt = $modifiedAt;

        return $this;
    }

    public function getVersion(): ?float {
        return $this->version;
    }

    public function setVersion(float $version): self {
        $this->version = $version;

        return $this;
    }

    public function getIsDeleted(): ?bool {
        return $this->isDeleted;
    }

    public function setIsDeleted(bool $isDeleted): self {
        $this->isDeleted = $isDeleted;

        return $this;
    }
}
