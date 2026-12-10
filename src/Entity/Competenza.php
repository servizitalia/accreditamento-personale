<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'competenza')]
class Competenza
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    public string $nome;

    #[ORM\Column]
    public bool $attiva = true;

    /** @var Collection<int, Collaboratore> */
    #[ORM\ManyToMany(targetEntity: Collaboratore::class, mappedBy: 'competenzeCatalogo')]
    public Collection $collaboratori;

    public function __construct()
    {
        $this->collaboratori = new ArrayCollection();
    }
}






