<?php

namespace App\Entity;

use App\Repository\GridRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: GridRepository::class)]
class Grid {
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', options: ['unsigned' => true])]
    private $id;

    #[ORM\ManyToOne(targetEntity: Region::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private $region;

    #[ORM\Column(name: '`row`', type: 'tinyint')]
    private $row;

    #[ORM\Column(type: 'tinyint')]
    private $col;

    public function getId(): ?int {
        return $this->id;
    }

    public function getRegion(): ?Region {
        return $this->region;
    }

    public function setRegion(?Region $region): self {
        $this->region=$region;

        return $this;
    }

    public function getRow() {
        return $this->row;
    }

    public function setRow($row): self {
        $this->row=$row;

        return $this;
    }

    public function getCol() {
        return $this->col;
    }

    public function setCol($col): self {
        $this->col=$col;

        return $this;
    }
}
