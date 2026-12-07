<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Une ligne de technologie : un nom et une clé d'icône.
 *
 * Les icônes sont des SVG dessinés dans le projet : aucun appel réseau,
 * aucune dépendance externe.
 */
class TechnologieType extends AbstractType
{
    /** Icônes disponibles, utilisées comme clé dans le template. */
    public const ICONES = [
        'bootstrap' => 'Bootstrap',
        'css' => 'CSS',
        'doctrine' => 'Doctrine',
        'figma' => 'Figma',
        'git' => 'Git',
        'html' => 'HTML',
        'ia' => 'Intelligence artificielle',
        'javascript' => 'JavaScript',
        'mysql' => 'MySQL',
        'node' => 'Node.js',
        'php' => 'PHP',
        'python' => 'Python',
        'react' => 'React',
        'symfony' => 'Symfony',
        'tailwind' => 'Tailwind CSS',
        'typescript' => 'TypeScript',
        'vue' => 'Vue.js',
    ];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom affiché',
                'attr' => ['placeholder' => 'Symfony', 'maxlength' => 40],
                'required' => false,
            ])
            ->add('icone', ChoiceType::class, [
                'label' => 'Icône',
                'choices' => self::ICONES,
                'required' => false,
                'placeholder' => 'Aucune',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }
}
