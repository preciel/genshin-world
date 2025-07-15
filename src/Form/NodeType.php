<?php

namespace App\Form;

use App\Entity\Node;
use App\Extension\PhpExtension;
use App\Kernel;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class NodeType extends AbstractType {
    public function __construct(private PhpExtension $phpExtension) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void {
        /** @var Node $node */
        $node =$options['data'];


        if($options['data_route'] == 'bo_node_delete') {
            $builder->add('isDeleted', HiddenType::class, array(
                'data'=>true,
                'required'=>true
            ));
        } else {
            $coordinate = $node->getCoordinate();
            $versions=Kernel::SUPPORTED_GAME_VERSION;

            foreach($versions as $key=>$version) {
                if($version < Kernel::GAME_VERSION) {
                    unset($versions[$key]);
                }
            }

            $builder->add('quantity', TextType::class, array(
                        'attr'=>array(
                            'pattern'=>'^([1-9]|[1-9]\d|1\d\d|2[0-4]\d|25[0-5])$',
                        ),
                        'data' => $this->phpExtension->strEndWith($options['data_route'], '_new') ? $node->getWorldmark()->getDefaultQuantityValue() : $node->getQuantity()
                    ))
                    ->add('primogem', TextType::class, array(
                        'attr'=>array(
                            'pattern'=>'^([0-9]|[1-9][0-9]{1-2})$',
                        ),
                        'data' => $this->phpExtension->strEndWith($options['data_route'], '_new') ? $node->getWorldmark()->getDefaultPrimogemValue() : $node->getPrimogem()
                    ))
                    ->add('coordinate', HiddenType::class)
                    ->add('coordX', NumberType::class, array(
                        'attr'=>array(
                            'readonly'=>true,
                            'disabled'=>true,
                        ),
                        'data'=>$coordinate['x'],
                        'mapped'=>false,
                    ))
                    ->add('coordY', NumberType::class, array(
                        'attr'=>array(
                            'readonly'=>true,
                            'disabled'=>true,
                        ),
                        'data'=>$coordinate['y'],
                        'mapped'=>false,
                    ))
                    ->add('description', TextareaType::class, array(
                        'required'=>false
                    ))
                    ->add('screenshotA', FileType::class, array(
                        'data'=>null,
                        'required'=>false,
                    ))
                    ->add('screenshotB', FileType::class, array(
                        'data'=>null,
                        'required'=>false,
                    ))
                    ->add('screenshotC', FileType::class, array(
                        'data'=>null,
                        'required'=>false,
                    ))
                    ->add('screenshotD', FileType::class, array(
                        'data'=>null,
                        'required'=>false,
                    ))
                    ->add('screenshotE', FileType::class, array(
                        'data'=>null,
                        'required'=>false,
                    ))
                    ->add('version', ChoiceType::class, array(
                        'choices' => array_combine($versions, $versions),
                        'data' => $this->phpExtension->strEndWith($options['data_route'], '_new') ? Kernel::GAME_VERSION : ($options['data']->getVersion() < Kernel::GAME_VERSION ? Kernel::GAME_VERSION : $options['data']->getVersion()),
                        'expanded' => true,
                        'multiple' => false,
                        'required' => true,
                    ));
                    // ->add('createAt')
                    // ->add('modifiedAt')

                    // ->add('isDeleted')
                    // ->add('grid')
                    // ->add('worldmark')

            $builder->get('coordinate')
                    ->addModelTransformer(new CallbackTransformer(
                        function($array) use ($builder) {
                            return json_encode($array);
                        },
                        function($string) use ($builder) {
                            return json_decode($string, true);
                        }
                    ));
        }
    }

    public function configureOptions(OptionsResolver $resolver): void {
        $resolver->setDefaults(array(
            'data_class'=>Node::class,
            'data_route'=>null,
        ));
    }
}
