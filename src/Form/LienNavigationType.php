<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\LienNavigation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire d'ajout et de modification d'un lien de la barre de navigation.
 */
class LienNavigationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('libelle', TextType::class, [
                'label' => 'champ.texte_du_lien',
                'attr' => ['placeholder' => 'champ.projets', 'maxlength' => 60],
            ])
            ->add('cible', TextType::class, [
                'label' => 'champ.destination',
                'attr' => ['placeholder' => 'champ.projets_ou_https_exemple_fr', 'maxlength' => 255],
                'help' => 'champ.ancre_de_la_page_d_accueil_projets',
            ])
            ->add('position', IntegerType::class, [
                'label' => 'champ.ordre_d_affichage_2',
                'required' => false,
                'empty_data' => '0',
                'attr' => ['min' => 0, 'max' => 999],
            ])
            ->add('actif', CheckboxType::class, [
                'label' => 'champ.afficher_ce_lien_dans_la_navigation',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => LienNavigation::class,
            'attr' => ['novalidate' => 'novalidate'],
        ]);
    }
}
