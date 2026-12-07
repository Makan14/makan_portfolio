<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Logo;
use App\Enum\CategorieLogo;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Formulaire d'ajout et de modification d'un fichier de l'écran Logos.
 *
 * La catégorie choisie détermine les formats acceptés, la taille maximale et
 * le dossier de destination : les règles sont posées dynamiquement, au moment
 * où le formulaire est soumis.
 */
class LogoType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('categorie', EnumType::class, [
                'class' => CategorieLogo::class,
                'label' => 'champ.categorie_fichier',
                'choice_label' => static fn (CategorieLogo $categorie): TranslatableMessage => new TranslatableMessage(
                    $categorie->libelle(),
                    domain: 'messages'
                ),
                'help' => 'champ.categorie_fichier_aide',
                'placeholder' => false,
            ])
            ->add('nom', TextType::class, [
                'label' => 'champ.nom_affiche',
                'attr' => ['placeholder' => 'champ.symfony', 'maxlength' => 60],
                'help' => 'champ.texte_affiche_a_droite_du_logo',
            ])
            ->add('fichierLogo', FileType::class, [
                'label' => 'champ.fichier_du_logo',
                'required' => $options['mode'] === 'creation',
                'mapped' => true,
                // Tous les formats sont proposés ici : c'est la catégorie
                // choisie qui décide, à la validation, de ceux qui passent.
                'attr' => ['accept' => 'image/png,image/jpeg,image/webp,image/svg+xml,application/pdf'],
                'help' => 'champ.formats_par_categorie',
            ])
            ->add('position', IntegerType::class, [
                'label' => 'champ.ordre_d_affichage_2_2',
                'required' => false,
                'empty_data' => '0',
                'attr' => ['min' => 0, 'max' => 999],
                'help' => 'champ.nombres_les_plus_petits_apparaissent_en',
            ]);

        // Les contraintes sont posées avant la validation du fichier : le
        // champ est reconstruit avec les règles de la catégorie choisie.
        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $evenement) use ($options): void {
            $donnees = $evenement->getData();
            $categorie = CategorieLogo::tryFrom((string) ($donnees['categorie'] ?? '')) ?? CategorieLogo::COMPETENCES;

            $evenement->getForm()->add('fichierLogo', FileType::class, [
                'label' => 'champ.fichier_du_logo',
                // En création, le fichier reste obligatoire.
                'required' => $options['mode'] === 'creation',
                'mapped' => true,
                'attr' => ['accept' => $categorie->accept()],
                'help' => $categorie->aideFichier(),
                'constraints' => [
                    new Assert\File(
                        maxSize: $categorie->tailleMaximale(),
                        mimeTypes: $categorie->typesAcceptes(),
                        mimeTypesMessage: $categorie->messageFormat(),
                        maxSizeMessage: $categorie->messageTaille(),
                    ),
                ],
            ]);
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Logo::class,
            'attr' => ['novalidate' => 'novalidate'],
            // « creation » rend le fichier obligatoire, « modification » le rend optionnel.
            'mode' => 'creation',
        ]);

        $resolver->setAllowedValues('mode', ['creation', 'modification']);
    }
}
