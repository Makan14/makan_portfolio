<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\MessageContact;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire de contact visible sur la page publique.
 */
class MessageContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('entreprise', TextType::class, [
                'label' => 'champ.nom_de_l_entreprise',
                'required' => false,
                'attr' => ['placeholder' => 'champ.nom_de_l_entreprise_2'],
            ])
            ->add('email', EmailType::class, [
                'label' => 'champ.email',
                'attr' => ['placeholder' => 'champ.vous_exemple_fr_2'],
            ])
            ->add('telephone', TelType::class, [
                'label' => 'champ.telephone',
                'required' => false,
                'attr' => ['placeholder' => 'champ.telephone_2'],
            ])
            ->add('objet', TextType::class, [
                'label' => 'champ.objet',
                'attr' => ['placeholder' => 'champ.objet_2'],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'champ.message',
                'attr' => ['rows' => 6, 'placeholder' => 'champ.message_2'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => MessageContact::class,
            'attr' => ['novalidate' => 'novalidate'],
        ]);
    }
}
