<?php

namespace App\Form;

use App\Entity\Region;
use App\Extension\PhpExtension;
use App\Kernel;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RegionType extends AbstractType {
    private array $parameters;

    public function __construct(ParameterBagInterface $parameterBag,
                                private PhpExtension $phpExtension) {
        $this->parameters=array('assets'=>$parameterBag->get('assets'));
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void {
        $icons=array();
        $finder=new Finder();
        $finder->files()->in($this->parameters['assets']['img']['region'])
               ->name('*.png')
               ->sortByName();

        foreach($finder as $fileInfo) {
            $icons[$fileInfo->getBasename()]=$fileInfo->getBasename();
        }

        $builder->add('parentRegion')
                ->add('name', TextType::class, array(
                    'attr'=>array(
                        'data-slug-target'=>'region_name'
                    )
                ))
                ->add('slug', TextType::class, array(
                    'attr'=>array(
                        'data-slug-source'=>'region_name',
                        'readonly'=>'readonly'
                    )
                ))
                ->add('isAlias', ChoiceType::class, array(
                    'choices'=>array('No'=>0, 'Yes'=>1),
                    'data'=>$this->phpExtension->strEndWith($options['data_route'], '_new') ? 0 : $options['data']->getIsAlias(),
                    'expanded' => true,
                    'multiple' => false,
                    'required' => true,
                ))
                ->add('anchor', TextType::class, array('required' => false))
                ->add('description', TextareaType::class, array(
                    'required'=>false
                ))
                ->add('icon', ChoiceType::class, array(
                    'choices'=>$icons,
                    'expanded'=>true,
                    'required'=>true,
                ))
                ->add('mapBackground', ChoiceType::class, array(
                    'choices' => array(
                        'Sea' => 'sea',
                        'Sand' => 'sand',
                    ),
                    'expanded'=>true,
                    'required' => true,
                ))
                ->add('version', ChoiceType::class, array(
                    'choices'=>array_combine(Kernel::SUPPORTED_GAME_VERSION, Kernel::SUPPORTED_GAME_VERSION),
                    'data'=>$this->phpExtension->strEndWith($options['data_route'], '_new') ? Kernel::GAME_VERSION : $options['data']->getVersion(),
                ))
                ->add('sortOrder', TextType::class, array(
                    // 'attr'=>array('pattern'=>'^([1-9]|[1-9]\d|1\d\d|2[0-4]\d|25[0-5])$'),
                ))
                ->add('isActive', ChoiceType::class, array(
                    'choices'=>array('No'=>0, 'Yes'=>1),
                    'data'=>$this->phpExtension->strEndWith($options['data_route'], '_new') ? 1 : $options['data']->getIsActive(),
                    'expanded' => true,
                    'multiple' => false,
                    'required' => true,
                ));

        if($this->phpExtension->strEndWith($options['data_route'], '_new')) {
            $builder->add('gridHeight', TextType::class, array(
                        'attr'=>array(
                            'pattern'=>'^([1-9]|[1-9]\d|1\d\d|2[0-4]\d|25[0-5])$',
                        ),
                    ))
                    ->add('gridWidth', TextType::class, array(
                        'attr'=>array(
                            'pattern'=>'^([1-9]|[1-9]\d|1\d\d|2[0-4]\d|25[0-5])$',
                        ),
                    ));
        }
    }

    public function configureOptions(OptionsResolver $resolver): void {
        $resolver->setDefaults(array(
            'data_class'=>Region::class,
            'data_route'=>null,
        ));
    }
}
