<?php

namespace App\Form;

use App\Entity\Grid;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class GridType extends AbstractType {
    public function buildForm(FormBuilderInterface $builder, array $options): void {
        // $builder->add('row')
        //         ->add('col')
        //         ->add('region');
        $builder->add('positions', ChoiceType::class, array(
            'choices' => array(
                'Add row before' => 'row_before',
                'Add row after' => 'row_after',
                'Add column before' => 'column_before',
                'Add column after' => 'column_after',
            ),
            'data'=>null,
            'mapped'=>false,
            'expanded'=>true,
            'multiple'=>true,
            'required'=>false,
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void {
        $resolver->setDefaults(array(
            'data_class' => Grid::class,
            'data_route' => null,
        ));
    }
}
