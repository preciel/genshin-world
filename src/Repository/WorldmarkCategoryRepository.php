<?php

namespace App\Repository;

use App\Entity\WorldmarkCategory;
use App\Form\WorldmarkCategoryType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * @method WorldmarkCategory|null find($id, $lockMode=null, $lockVersion=null)
 * @method WorldmarkCategory|null findOneBy(array $criteria, array $orderBy=null)
 * @method WorldmarkCategory[]    findAll()
 * @method WorldmarkCategory[]    findBy(array $criteria, array $orderBy=null, $limit=null, $offset=null)
 */
class WorldmarkCategoryRepository extends ServiceEntityRepository {
    public function __construct(ManagerRegistry $registry,
                                private RouterInterface $router,
                                private FormFactoryInterface $formFactory) {
        parent::__construct($registry, WorldmarkCategory::class);
    }

    public function getForm(string $route, WorldmarkCategory $worldmarkCategory): FormInterface {
        $params=$worldmarkCategory->getId() !== null ? array('id'=>$worldmarkCategory->getId()) : array();

        return $this->formFactory->create(WorldmarkCategoryType::class, $worldmarkCategory, array(
            'action'=>$this->router->generate($route, $params),
            'method'=>'post',
            'data_route'=>$route,
        ));
    }
}
