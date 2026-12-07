<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Isotope;
use App\Entity\Projet;
use App\Repository\IsotopeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire d'ajout et de modification d'un projet.
 */
class ProjetType extends AbstractType
{
    public function __construct(
        private readonly IsotopeRepository $isotopeRepository,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'champ.nom_du_projet',
                'attr' => ['placeholder' => 'champ.webblog', 'maxlength' => 160],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'champ.description_2',
                'attr' => ['rows' => 6, 'placeholder' => 'champ.decrivez_le_projet_les_technologies_et_le'],
            ])
            // Plusieurs isotopes possibles : un projet peut apparaître dans
            // plusieurs filtres. Les isotopes se créent depuis l'espace privé.
            ->add('isotopes', ChoiceType::class, [
                'label' => 'champ.isotopes',
                'choices' => $this->isotopeRepository->trouverOrdonnees(),
                'choice_label' => static fn (Isotope $isotope): string => $isotope->getNom(),
                'choice_value' => static fn (?Isotope $isotope): ?string => $isotope?->getId() === null
                    ? null
                    : (string) $isotope->getId(),
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'by_reference' => false,
                'help' => 'champ.aide_isotopes',
            ])
            ->add('lien', UrlType::class, [
                'label' => 'champ.lien_du_projet',
                'required' => false,
                'attr' => ['placeholder' => 'champ.https_exemple_fr'],
                'help' => 'champ.adresse_ouverte_quand_un_visiteur_clique',
            ])
            ->add('fichierImage', FileType::class, [
                'label' => 'champ.image_du_projet',
                'required' => false,
                'mapped' => true,
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'help' => 'champ.jpg_png_ou_webp_4_mo_maximum_laisser_vide',
            ])
            ->add('position', IntegerType::class, [
                'label' => 'champ.ordre_d_affichage_2_2_2',
                'required' => false,
                'empty_data' => '0',
                'attr' => ['min' => 0, 'max' => 999],
                'help' => 'champ.nombres_les_plus_petits_apparaissent_en_2',
            ])
            ->add('publie', CheckboxType::class, [
                'label' => 'champ.afficher_ce_projet_sur_le_site',
                'required' => false,
            ]);

        // La propriété est une Collection Doctrine : ce transformateur la
        // convertit en tableau le temps du formulaire, puis la reconstruit.
        $builder->get('isotopes')->addModelTransformer(new class implements DataTransformerInterface {
            public function transform(mixed $valeur): array
            {
                return $valeur instanceof Collection ? $valeur->toArray() : [];
            }

            public function reverseTransform(mixed $valeur): ArrayCollection
            {
                return new ArrayCollection(is_array($valeur) ? $valeur : []);
            }
        });

    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Projet::class,
            'attr' => ['novalidate' => 'novalidate'],
        ]);
    }
}
