<?php

namespace App\Form;

use App\Entity\Venue;
use App\Entity\Zone;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ZoneType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('venue', EntityType::class, [
                'class' => Venue::class,
                'label' => 'Lieu',
                'placeholder' => 'Choisir un lieu...',
            ])
            ->add('nom', TextType::class, [
                'label' => 'Nom de la zone',
                'attr' => ['placeholder' => 'Ex. Fosse, Gradins, Carré VIP...'],
            ])
            ->add('capacite', IntegerType::class, [
                'label' => 'Capacité de la zone',
                'attr' => ['min' => 1],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Zone::class,
        ]);
    }
}
