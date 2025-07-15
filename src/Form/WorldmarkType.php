<?php

namespace App\Form;

use App\Entity\Item;
use App\Entity\Monster;
use App\Entity\Region;
use App\Entity\Worldmark;
use App\Extension\PhpExtension;
use App\Kernel;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class WorldmarkType extends AbstractType {
    public function __construct(private PhpExtension $phpExtension) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void {
        $builder->add('name', TextType::class, array(
                    'attr' => array('data-slug-target' => 'worldmark_name'),
                ))
                ->add('slug', TextType::class, array(
                    'attr' => array(
                        'data-slug-source' => 'worldmark_name',
                        // 'readonly' => 'readonly',
                    ),
                ))
                ->add('description', TextareaType::class, array(
                    'required' => false,
                ))
                ->add('defaultQuantityValue', TextType::class, array(
                    'attr' => array(
                        'pattern' => '^([1-9]|[1-9]\d|1\d\d|2[0-4]\d|25[0-5])$',
                    ),
                ))
                ->add('defaultPrimogemValue', TextType::class, array(
                    'attr' => array(
                        'pattern' => '^([0-9]|[1-9]\d|1\d\d|2[0-4]\d|25[0-5])$',
                    ),
                ))
                ->add('icon', FileType::class, array(
                    'data' => null,
                    'required' => false,
                ))
                ->add('canBeHidden')
                ->add('item', EntityType::class, array(
                    'class' => Item::class,
                    'query_builder' => function(EntityRepository $er) {
                        $qb = $er->createQueryBuilder("item");

                        return $qb->addSelect("category")
                                  ->join("item.category", "category")
                                  ->orderBy("category.name")
                                  ->addOrderBy("item.name");
                    },
                    'group_by' => 'category',
                    'required' => false,
                ))
                ->add('monster', EntityType::class, array(
                    'class' => Monster::class,
                    'query_builder' => function(EntityRepository $er) {
                        $qb = $er->createQueryBuilder("monster");

                        return $qb->addSelect("category")
                                  ->join("monster.category", "category")
                                  ->orderBy("category.name")
                                  ->addOrderBy("monster.name");
                    },
                    'group_by' => 'category',
                    'required' => false,
                ))
                ->add('regions', EntityType::class, array(
                    'class' => Region::class,
                    'query_builder' => function(EntityRepository $er) {
                        $qb = $er->createQueryBuilder("regions");

                        return $qb->andWhere($qb->expr()->eq("regions.isActive", 1));
                    },
                    'expanded' => true,
                    'multiple' => true,
                ))
                ->add('version', ChoiceType::class, array(
                    'choices' => array_combine(Kernel::SUPPORTED_GAME_VERSION, Kernel::SUPPORTED_GAME_VERSION),
                    'data' => $this->phpExtension->strEndWith($options['data_route'], '_new') ? Kernel::GAME_VERSION : $options['data']->getVersion(),
                ))
                ->add('sortOrder', TextType::class, array(
                    // 'attr'=>array('pattern'=>'^([1-9]|[1-9]\d|1\d\d|2[0-4]\d|25[0-5])$'),
                ));
    }

    public function configureOptions(OptionsResolver $resolver): void {
        $resolver->setDefaults(array(
            'data_class'=>Worldmark::class,
            'data_route'=>null,
        ));
    }
}
