<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\ReseauSocial;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire d'ajout et de modification d'une icône de réseau social.
 */
class ReseauSocialType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'champ.nom_du_reseau',
                'attr' => ['placeholder' => 'champ.github', 'maxlength' => 60],
                'help' => 'champ.sert_de_texte_alternatif_profil_github_de',
            ])
            ->add('url', UrlType::class, [
                'label' => 'champ.lien_ouvert_au_clic',
                'attr' => ['placeholder' => 'champ.https_github_com_makan14'],
                'default_protocol' => 'https',
            ])
            ->add('fichierIcone', FileType::class, [
                'label' => 'champ.icone',
                'required' => $options['mode'] === 'creation',
                'attr' => ['accept' => 'image/png,image/jpeg,image/webp,image/svg+xml,application/pdf'],
                'help' => 'champ.png_jpg_svg_webp_ou_pdf_4_mo_maximum',
            ])
            ->add('position', IntegerType::class, [
                'label' => 'champ.ordre_d_affichage_2_2_2_2',
                'required' => false,
                'empty_data' => '0',
                'attr' => ['min' => 0, 'max' => 999],
                'help' => 'champ.nombres_les_plus_petits_apparaissent_en_2_2',
            ])
            ->add('actif', CheckboxType::class, [
                'label' => 'champ.afficher_cette_icone_sur_le_site',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ReseauSocial::class,
            'attr' => ['novalidate' => 'novalidate'],
            'mode' => 'creation',
        ]);

        $resolver->setAllowedValues('mode', ['creation', 'modification']);
    }
}
