<?php

namespace App\Form;

use App\Entity\ItemCategory;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ItemCategoryType extends AbstractType {
    public function buildForm(FormBuilderInterface $builder, array $options): void {
        $builder->add('name', TextType::class, array(
                    'attr' => array('data-slug-target' => 'item_category_name')
                ))
                ->add('slug', TextType::class, array(
                    'attr' => array(
                        'data-slug-source' => 'item_category_name',
                        'readonly' => 'readonly',
                    ),
                ))
                ->add('sortOrder', TextType::class, array(
                    // 'attr' => array('pattern'=>'^([1-9]|[1-9]\d|1\d\d|2[0-4]\d|25[0-5])$'),
                ));
    }

    public function configureOptions(OptionsResolver $resolver): void {
        $resolver->setDefaults(array(
            'data_class' => ItemCategory::class,
            'data_route' => null,
        ));
    }
}
