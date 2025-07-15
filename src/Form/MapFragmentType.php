<?php

namespace App\Form;

use App\Entity\Map;
use App\Extension\PhpExtension;
use App\Kernel;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MapFragmentType extends AbstractType {
    public function __construct(private PhpExtension $phpExtension) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void {
        $builder->add('row', TextType::class, array(
                    'attr'=>array('pattern'=>'[0-9]'),
                ))
                ->add('col', TextType::class, array(
                    'attr'=>array('pattern'=>'[0-9]'),
                ))
                ->add('fragment', FileType::class, array(
                    'data_class'=>null,
                    'required'=>false,
                ))
                ->add('version', ChoiceType::class, array(
                    'choices'=>array_combine(Kernel::SUPPORTED_GAME_VERSION, Kernel::SUPPORTED_GAME_VERSION),
                    'data'=>$this->phpExtension->strEndWith($options['data_route'], '_new') ? Kernel::GAME_VERSION : $options['data']->getVersion(),
                ));
                // ->add('modifiedAt')
                // ->add('region');

        if($this->phpExtension->strEndWith($options['data_route'], '_edit')) {
            $builder->add('blank', CheckboxType::class, array(
                'mapped'=>false,
                'required'=>false,
            ));
        }
    }

    public function configureOptions(OptionsResolver $resolver): void {
        $resolver->setDefaults([
            'data_class'=>Map::class,
            'data_route'=>null,
        ]);
    }
}
