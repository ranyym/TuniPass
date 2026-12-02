<?php

namespace App\Service;

use App\Entity\Order;
use App\Entity\Ticket;
use App\Entity\TypeTicket;
use App\Entity\User;
use App\Enum\CmdStatut;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class OrderService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CartService $cartService,
    ) {
    }

    public function createOrderFromCart(User $user): Order
    {
        $rawCart = $this->cartService->getRawCart();
        if ($rawCart === []) {
            throw new \DomainException('Votre panier est vide.');
        }

        $order = $this->entityManager->wrapInTransaction(function () use ($user, $rawCart): Order {
            $order = new Order();
            $order->setUser($user);

            foreach ($rawCart as $typeTicketId => $quantity) {
                $quantity = (int) $quantity;
                if ($quantity <= 0) {
                    continue;
                }

                /** @var TypeTicket|null $typeTicket */
                $typeTicket = $this->entityManager->find(
                    TypeTicket::class,
                    (int) $typeTicketId,
                    LockMode::PESSIMISTIC_WRITE
                );

                if ($typeTicket === null) {
                    throw new \DomainException('Un des types de billets sélectionnés n\'existe plus.');
                }

                if (!$typeTicket->verifierDisponibilite($quantity)) {
                    throw new \DomainException(
                        sprintf(
                            'Stock insuffisant pour "%s" (%s). Il reste %d place(s).',
                            $typeTicket->getNom(),
                            $typeTicket->getEvent()?->getTitre() ?? '',
                            $typeTicket->calculerPlacesRestantes()
                        )
                    );
                }

                $startSeat = $typeTicket->getTotalVendu() + 1;
                $zoneCode = $this->buildZonePrefix($typeTicket);

                for ($i = 0; $i < $quantity; ++$i) {
                    $ticket = new Ticket();
                    $ticket->setTypeTicket($typeTicket);
                    $ticket->setPrixUnitaire((string) $typeTicket->getPrix());
                    $ticket->setNumPlace(sprintf('%s-%03d', $zoneCode, $startSeat + $i));
                    $order->addTicket($ticket);
                }

                $typeTicket->incrementerTotalVendu($quantity);
            }

            if ($order->getTickets()->isEmpty()) {
                throw new \DomainException('Aucun billet valide dans le panier.');
            }

            $order->valider();
            $this->entityManager->persist($order);

            return $order;
        });

        $this->cartService->clear();

        return $order;
    }

    public function cancelOrder(Order $order): void
    {
        if (!$order->isCancellable()) {
            throw new \DomainException('Cette commande ne peut plus être annulée.');
        }

        $this->entityManager->wrapInTransaction(function () use ($order): void {
            $orderManaged = $this->entityManager->find(Order::class, $order->getId(), LockMode::PESSIMISTIC_WRITE);
            if ($orderManaged === null || !$orderManaged->isCancellable()) {
                throw new \DomainException('Cette commande ne peut plus être annulée.');
            }

            $countsByType = [];
            foreach ($orderManaged->getTickets() as $ticket) {
                $typeId = $ticket->getTypeTicket()?->getId();
                if ($typeId !== null) {
                    $countsByType[$typeId] = ($countsByType[$typeId] ?? 0) + 1;
                }
            }

            foreach ($countsByType as $typeId => $qtyToRelease) {
                $lockedType = $this->entityManager->find(
                    TypeTicket::class,
                    $typeId,
                    LockMode::PESSIMISTIC_WRITE
                );
                $lockedType?->decrementerTotalVendu($qtyToRelease);
            }

            $orderManaged->annuler();
        });
    }

    public function updateStatus(Order $order, CmdStatut $newStatus): void
    {
        $oldStatus = $order->getStatut();
        if ($oldStatus === $newStatus) {
            return;
        }

        if ($newStatus === CmdStatut::ANNULE && $oldStatus->isCancellable()) {
            $this->cancelOrder($order);
            return;
        }

        $order->setStatut($newStatus);
        $this->entityManager->flush();
    }

    private function buildZonePrefix(TypeTicket $typeTicket): string
    {
        $zoneName = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $typeTicket->getZone()?->getNom() ?? 'Z') ?? 'Z');
        $prefix = substr($zoneName ?: 'Z', 0, 3);

        return sprintf('%s%d', $prefix, $typeTicket->getZone()?->getId() ?? 0);
    }
}
