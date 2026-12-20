<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Certification;
use App\Entity\Isotope;
use App\Repository\IsotopeRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CertificationType extends AbstractType
{
    public function __construct(private readonly IsotopeRepository $isotopeRepository)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => 'champ.titre_diplome',
                'attr' => ['maxlength' => 160],
            ])
            ->add('estCertification', ChoiceType::class, [
                'label' => false,
                'choices' => [
                    'admin.diplome' => false,
                    'admin.certification' => true,
                ],
                'expanded' => true,
                'multiple' => false,
                'required' => true,
                'choice_translation_domain' => 'messages',
            ])
            ->add('annee', IntegerType::class, [
                'label' => 'champ.annee_obtention',
                'attr' => ['min' => 1950, 'max' => 2100],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'champ.description_diplome',
                'attr' => ['rows' => 5, 'maxlength' => 2000],
            ])
            ->add('isotopes', EntityType::class, [
                'class' => Isotope::class,
                'label' => 'champ.isotopes',
                'choices' => $this->isotopeRepository->trouverOrdonnees(),
                'choice_label' => 'nom',
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'by_reference' => false,
            ])
            ->add('lien', UrlType::class, [
                'label' => 'champ.lien_verification_diplome',
                'required' => false,
                'default_protocol' => 'https',
                'help' => 'champ.lien_verification_diplome_aide',
            ])
            ->add('fichierImage', FileType::class, [
                'label' => 'champ.image_diplome',
                'mapped' => true,
                'required' => $options['mode'] === 'creation',
                'attr' => ['accept' => 'image/png,image/jpeg,image/webp'],
                'help' => 'champ.image_diplome_aide',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Certification::class,
            'attr' => ['novalidate' => 'novalidate'],
            'mode' => 'creation',
        ]);
        $resolver->setAllowedValues('mode', ['creation', 'modification']);
    }
}
