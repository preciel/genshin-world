<?php

namespace App\Form;

use App\Entity\Monster;
use App\Extension\PhpExtension;
use App\Kernel;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MonsterType extends AbstractType {
    public function __construct(private PhpExtension $phpExtension) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void {
        $builder->add('name', TextType::class, array(
                    'attr'=>array(
                        'data-slug-target'=>'monster_name'
                    )
                ))
                ->add('slug', TextType::class, array(
                    'attr'=>array(
                        'data-slug-source'=>'monster_name',
                        'readonly'=>'readonly'
                    )
                ))
                ->add('description', TextareaType::class, array(
                    'required'=>false
                ))
                ->add('icon', FileType::class, array(
                    'data'=>null,
                    'required'=>false,
                ))
                ->add('version', ChoiceType::class, array(
                    'choices'=>array_combine(Kernel::SUPPORTED_GAME_VERSION, Kernel::SUPPORTED_GAME_VERSION),
                    'data'=>$this->phpExtension->strEndWith($options['data_route'], '_new') ? Kernel::GAME_VERSION : $options['data']->getVersion(),
                ));

        if($this->phpExtension->strEndWith($options['data_route'], '_edit')) {
            $builder->add('removeFile', CheckboxType::class, array(
                'mapped'=>false,
                'required'=>false,
            ));
        }
    }

    public function configureOptions(OptionsResolver $resolver): void {
        $resolver->setDefaults(array(
            'data_class'=>Monster::class,
            'data_route'=>null,
        ));
    }
}
