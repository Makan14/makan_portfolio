<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Isotope;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire d'ajout et de modification d'une catégorie de projets.
 *
 * Le slug n'est pas demandé : il est calculé à partir du nom.
 */
class IsotopeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'champ.nom_de_la_categorie',
                'attr' => ['placeholder' => 'champ.exemple_data_visualisation', 'maxlength' => 60],
                'help' => 'champ.ce_nom_apparait_sur_les_boutons_de_filtre',
            ])
            ->add('position', IntegerType::class, [
                'label' => 'champ.ordre_d_affichage_filtre',
                'required' => false,
                'empty_data' => '0',
                'attr' => ['min' => 0, 'max' => 999],
                'help' => 'champ.nombres_les_plus_petits_apparaissent_en_premier',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Isotope::class,
            'attr' => ['novalidate' => 'novalidate'],
        ]);
    }
}
