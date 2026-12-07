<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\ParametreSite;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire des textes affichés sur la page d'accueil.
 */
class ParametreSiteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nomAffiche', TextType::class, [
                'label' => 'champ.nom_affiche_en_haut_du_site',
                'attr' => ['placeholder' => 'champ.makan_macalou', 'maxlength' => 120],
            ])
            ->add('titrePrincipal', TextType::class, [
                'label' => 'champ.titre_principal_partie_blanche',
                'attr' => ['placeholder' => 'champ.developpeur', 'maxlength' => 120],
            ])
            ->add('couleurTitre', ChoiceType::class, [
                'label' => 'champ.couleur_du_titre_principal',
                // La valeur technique (« orange ») part en base, le libellé
                // (« Orange ») s'affiche à côté de la pastille.
                'choices' => array_keys(ParametreSite::couleursDisponibles()),
                'choice_label' => static fn (string $valeur): TranslatableMessage => new TranslatableMessage(
                    ParametreSite::couleursDisponibles()[$valeur],
                    domain: 'messages'
                ),
                'choice_value' => static fn (?string $valeur): ?string => $valeur,
                'expanded' => true,
                'multiple' => false,
                'attr' => ['class' => 'pastilles-couleurs'],
            ])
            ->add('titreAccent', TextType::class, [
                'label' => 'champ.titre_principal_partie_orange',
                'attr' => ['placeholder' => 'champ.full_stack_2', 'maxlength' => 120],
            ])
            ->add('couleurAccent', ChoiceType::class, [
                'label' => 'champ.couleur_de_la_partie_orange',
                // La valeur technique (« orange ») part en base, le libellé
                // (« Orange ») s'affiche à côté de la pastille.
                'choices' => array_keys(ParametreSite::couleursDisponibles()),
                'choice_label' => static fn (string $valeur): TranslatableMessage => new TranslatableMessage(
                    ParametreSite::couleursDisponibles()[$valeur],
                    domain: 'messages'
                ),
                'choice_value' => static fn (?string $valeur): ?string => $valeur,
                'expanded' => true,
                'multiple' => false,
                'attr' => ['class' => 'pastilles-couleurs'],
            ])
            ->add('sousTitre', TextareaType::class, [
                'label' => 'champ.texte_sous_le_titre',
                'attr' => ['rows' => 3, 'placeholder' => 'champ.presentez_votre_activite_en_une_ou_deux'],
            ])
            ->add('libelleBouton', TextType::class, [
                'label' => 'champ.libelle_du_bouton_de_defilement',
                'attr' => ['placeholder' => 'champ.explore_mon_portfolio', 'maxlength' => 60],
            ])
            ->add('titreProjets', TextType::class, [
                'label' => 'champ.titre_de_la_section_projets',
                'attr' => ['maxlength' => 80],
            ])
            ->add('titreCompetences', TextType::class, [
                'label' => 'champ.titre_de_la_section_competences',
                'attr' => ['maxlength' => 80],
            ])
            ->add('introCompetences', TextareaType::class, [
                'label' => 'champ.introduction_de_la_section_competences',
                'required' => false,
                'attr' => ['rows' => 2],
            ])
            ->add('titreContact', TextType::class, [
                'label' => 'champ.titre_de_la_section_contact',
                'attr' => ['maxlength' => 80],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ParametreSite::class,
            'attr' => ['novalidate' => 'novalidate'],
        ]);
    }
}
