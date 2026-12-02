<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Event;
use App\Entity\Venue;
use App\Enum\EventStatut;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\NotNull;

class EventType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isEdit = $options['is_edit'];

        $afficheConstraints = [
            new Image(
                maxSize: '4M',
                mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                mimeTypesMessage: 'Veuillez uploader une image valide (JPG, PNG ou WebP, max 4 Mo).',
            ),
        ];

        if (!$isEdit) {
            $afficheConstraints[] = new NotNull(message: 'L\'affiche de l\'événement est obligatoire.');
        }

        $builder
            ->add('titre', TextType::class, [
                'label' => 'Titre de l\'événement',
                'attr' => ['placeholder' => 'Ex. Festival de Carthage - Soirée Symphonique'],
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'nom',
                'label' => 'Catégorie',
                'placeholder' => 'Sélectionner une catégorie...',
            ])
            ->add('venue', EntityType::class, [
                'class' => Venue::class,
                'label' => 'Lieu',
                'placeholder' => 'Sélectionner un lieu...',
            ])
            ->add('date', DateTimeType::class, [
                'label' => 'Date et heure',
                'widget' => 'single_text',
            ])
            ->add('statut', EnumType::class, [
                'class' => EventStatut::class,
                'label' => 'Statut',
                'choice_label' => static fn (EventStatut $statut): string => $statut->label(),
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description complète',
                'attr' => ['rows' => 5],
            ])
            ->add('afficheFile', FileType::class, [
                'label' => $isEdit ? 'Nouvelle affiche (laisser vide pour conserver)' : 'Affiche de l\'événement (obligatoire)',
                'mapped' => false,
                'required' => !$isEdit,
                'constraints' => $afficheConstraints,
            ])
            ->add('galleryFiles', FileType::class, [
                'label' => 'Images complémentaires (galerie, optionnel)',
                'mapped' => false,
                'multiple' => true,
                'required' => false,
                'constraints' => [
                    new All([
                        new Image(
                            maxSize: '4M',
                            mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                            mimeTypesMessage: 'Chaque image doit être au format JPG, PNG ou WebP (max 4 Mo).',
                        ),
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Event::class,
            'is_edit' => false,
        ]);
    }
}
