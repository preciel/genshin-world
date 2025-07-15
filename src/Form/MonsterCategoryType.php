<?php

namespace App\Form;

use App\Entity\MonsterCategory;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MonsterCategoryType extends AbstractType {
    public function buildForm(FormBuilderInterface $builder, array $options): void {
        $builder->add('name', TextType::class, array(
                'attr'=>array('data-slug-target'=>'monster_category_name')
            ))
            ->add('slug', TextType::class, array(
                'attr'=>array(
                    'data-slug-source'=>'monster_category_name',
                    'readonly'=>'readonly'
                )
            ));
    }

    public function configureOptions(OptionsResolver $resolver): void {
        $resolver->setDefaults(array(
            'data_class'=>MonsterCategory::class,
            'data_route'=>null,
        ));
    }
}
