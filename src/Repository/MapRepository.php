<?php

namespace App\Repository;

use App\Entity\Grid;
use App\Entity\Map;
use App\Form\MapType;
use App\Kernel;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * @method Map|null find($id, $lockMode=null, $lockVersion=null)
 * @method Map|null findOneBy(array $criteria, array $orderBy=null)
 * @method Map[]    findAll()
 * @method Map[]    findBy(array $criteria, array $orderBy=null, $limit=null, $offset=null)
 */
class MapRepository extends ServiceEntityRepository {
    public function __construct(ManagerRegistry $registry,
                                private RouterInterface $router,
                                private FormFactoryInterface $formFactory) {
        parent::__construct($registry, Map::class);
    }

    public function getForm(string $route, Grid $cell, Map $map): FormInterface {
        $params=$map->getId() !== null ? array('cellId'=>$cell->getId(), 'id'=>$map->getId()) : array('cellId'=>$cell->getId());

        return $this->formFactory->create(MapType::class, $map, array(
            'action'=>$this->router->generate($route, $params),
            'method'=>'post',
            'data_route'=>$route,
        ));
    }

    /**
     * @param array $cells
     * @param float $version
     * @return Map[]
     */
    public function getCellsMap(array $cells, float $version=Kernel::GAME_VERSION): array {
        $qb=$this->_em->createQueryBuilder();

        $qb->select("map")
           ->from(Map::class, "map")
           ->andWhere($qb->expr()->eq("map.version", ":param_version"))
           ->andWhere($qb->expr()->in("map.grid", ":param_in"));

        $qb->setParameter('param_in', $cells)
           ->setParameter("param_version", $version, Types::FLOAT);

        return $qb->getQuery()->getResult();
    }
}
