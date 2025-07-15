<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\IsTrue;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class SecurityType extends AbstractType {
    public function buildForm(FormBuilderInterface $builder, array $options): void {
        $builder->add('username')
                ->add('plainPassword', PasswordType::class, array(
                    // instead of being set onto the object directly,
                    // this is read and encoded in the controller
                    'mapped' => false,
                    'attr' => array('autocomplete' => 'new-password'),
                    'constraints' => array(
                        new NotBlank(array('message' => 'Please enter a password')),
                        new Length(array(
                            'min' => 6,
                            'minMessage' => 'Your password should be at least {{ limit }} characters',
                            // max length allowed by Symfony for security reasons
                            'max' => 4096,
                        )),
                    ),
                ))
                ->add('agreeTerms', CheckboxType::class, array(
                    'mapped' => false,
                    'constraints' => array(
                        new IsTrue(array('message' => 'You should agree to our terms.')),
                    ),
                    'label' => 'Agree non-existing terms',
                ));
    }

    public function configureOptions(OptionsResolver $resolver): void {
        $resolver->setDefaults(array(
            'data_class' => User::class,
            'data_route' => null,
        ));
    }
}
