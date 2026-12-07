<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Competence;
use App\Entity\Logo;
use App\Repository\LogoRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire d'ajout et de modification d'un bloc de compétences.
 */
class CompetenceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => 'champ.titre_du_bloc',
                'attr' => ['placeholder' => 'champ.full_stack', 'maxlength' => 120],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'champ.description',
                'attr' => ['rows' => 5, 'placeholder' => 'champ.presentez_les_technologies_maitrisees_dans'],
            ])
            ->add('logos', EntityType::class, [
                'class' => Logo::class,
                'label' => 'champ.logos_affiches',
                'choice_label' => 'nom',
                'multiple' => true,
                'expanded' => false,
                'required' => false,
                'by_reference' => false,
                'query_builder' => static fn (LogoRepository $depot) => $depot->createQueryBuilder('l')
                    ->orderBy('l.position', 'ASC')
                    ->addOrderBy('l.id', 'ASC'),
                'help' => 'champ.maintenez_ctrl_ou_cmd_pour_selectionner',
            ])
            // Envoi direct depuis l'explorateur de fichiers : chaque fichier
            // crée un logo et le coche dans la liste ci-dessus.
            ->add('fichiersLogos', FileType::class, [
                'label' => 'champ.ajouter_des_logos_depuis_mon_ordinateur',
                'mapped' => false,
                'required' => false,
                'multiple' => true,
                'attr' => ['accept' => '.png,.jpg,.jpeg,.webp,.svg,.pdf,image/*,application/pdf'],
                'help' => 'champ.selectionnez_un_ou_plusieurs_fichiers_png_jpg_webp_svg_ou_pdf_8_mo_maximum_par_fichier',
            ])
            ->add('position', IntegerType::class, [
                'label' => 'champ.ordre_d_affichage',
                'required' => false,
                'empty_data' => '0',
                'attr' => ['min' => 0, 'max' => 999],
            ]);

    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Competence::class,
            'attr' => ['novalidate' => 'novalidate'],
        ]);
    }
}
