<?php

namespace App\Form;

use App\Entity\Event;
use App\Entity\TypeTicket;
use App\Entity\Zone;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TypeTicketType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Event|null $fixedEvent */
        $fixedEvent = $options['event'];

        if ($fixedEvent === null) {
            $builder->add('event', EntityType::class, [
                'class' => Event::class,
                'choice_label' => static fn (Event $e): string => sprintf('%s (%s)', $e->getTitre(), $e->getVenue()?->getNom() ?? ''),
                'label' => 'Événement',
                'placeholder' => 'Choisir un événement...',
            ]);
        }

        $builder
            ->add('zone', EntityType::class, [
                'class' => Zone::class,
                'label' => 'Zone du lieu',
                'placeholder' => 'Choisir une zone...',
                'query_builder' => static function (EntityRepository $er) use ($fixedEvent) {
                    $qb = $er->createQueryBuilder('z')
                        ->join('z.venue', 'v')
                        ->addSelect('v')
                        ->orderBy('v.nom', 'ASC')
                        ->addOrderBy('z.nom', 'ASC');

                    if ($fixedEvent !== null && $fixedEvent->getVenue() !== null) {
                        $qb->where('z.venue = :venue')
                            ->setParameter('venue', $fixedEvent->getVenue());
                    }

                    return $qb;
                },
            ])
            ->add('nom', TextType::class, [
                'label' => 'Nom du type de billet',
                'attr' => ['placeholder' => 'Ex. Standard, VIP, Early Bird'],
            ])
            ->add('prix', MoneyType::class, [
                'label' => 'Prix unitaire',
                'currency' => 'TND',
                'scale' => 2,
            ])
            ->add('quantiteTotale', IntegerType::class, [
                'label' => 'Quota / Quantité totale',
                'attr' => ['min' => 1],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TypeTicket::class,
            'event' => null,
        ]);
    }
}
