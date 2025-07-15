<?php

namespace App\Repository;

use App\Entity\MonsterCategory;
use App\Form\MonsterCategoryType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * @method MonsterCategory|null find($id, $lockMode=null, $lockVersion=null)
 * @method MonsterCategory|null findOneBy(array $criteria, array $orderBy=null)
 * @method MonsterCategory[]    findAll()
 * @method MonsterCategory[]    findBy(array $criteria, array $orderBy=null, $limit=null, $offset=null)
 */
class MonsterCategoryRepository extends ServiceEntityRepository {
    public function __construct(ManagerRegistry $registry,
                                private RouterInterface $router,
                                private FormFactoryInterface $formFactory) {
        parent::__construct($registry, MonsterCategory::class);
    }

    public function getForm(string $route, MonsterCategory $monsterCategory): FormInterface {
        $params=$monsterCategory->getId() !== null ? array('id'=>$monsterCategory->getId()) : array();

        return $this->formFactory->create(MonsterCategoryType::class, $monsterCategory, array(
            'action'=>$this->router->generate($route, $params),
            'method'=>'post',
            'data_route'=>$route,
        ));
    }
}
