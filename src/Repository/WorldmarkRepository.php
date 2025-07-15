<?php

namespace App\Repository;

use App\Entity\Region;
use App\Entity\Worldmark;
use App\Entity\WorldmarkCategory;
use App\Form\WorldmarkType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * @method Worldmark|null find($id, $lockMode=null, $lockVersion=null)
 * @method Worldmark|null findOneBy(array $criteria, array $orderBy=null)
 * @method Worldmark[]    findAll()
 * @method Worldmark[]    findBy(array $criteria, array $orderBy=null, $limit=null, $offset=null)
 */
class WorldmarkRepository extends ServiceEntityRepository {
    /**
     * @param ManagerRegistry $registry
     * @param RouterInterface $router
     * @param FormFactoryInterface $formFactory
     */
    public function __construct(ManagerRegistry $registry,
                                private RouterInterface $router,
                                private FormFactoryInterface $formFactory) {
        parent::__construct($registry, Worldmark::class);
    }

    /**
     * @param Region $region
     * @param float $version
     * @return Worldmark[]
     */
    public function getRegionWorldmarks(Region $region, float $version): array {
        $qb=$this->_em->createQueryBuilder();

        $qb->select("worldmark")
           ->addSelect("category")
           ->from(Worldmark::class, "worldmark")
           ->join("worldmark.regions", "regions")
           ->join("worldmark.category", "category")
           ->andWhere($qb->expr()->eq("regions.id", ":param_regionId"))
           ->andWhere($qb->expr()->lte("worldmark.version", ":param_version"))
           ->orderBy("category.sortOrder")
           ->addOrderBy("worldmark.sortOrder");

        $qb->setParameters(array(
            'param_regionId'=>$region->getId(),
            'param_version'=>$version,
        ));

        return $qb->getQuery()->getResult();
    }

    public function getForm(string $route, WorldmarkCategory $worldmarkCategory, Worldmark $worldmark): FormInterface {
        $params=$worldmark->getId() !== null ? array('worldmarkCategoryId'=>$worldmarkCategory->getId(), 'id'=>$worldmark->getId()) : array('worldmarkCategoryId'=>$worldmarkCategory->getId());

        return $this->formFactory->create(WorldmarkType::class, $worldmark, array(
            'action'=>$this->router->generate($route, $params),
            'method'=>'post',
            'data_route'=>$route,
        ));
    }
}
