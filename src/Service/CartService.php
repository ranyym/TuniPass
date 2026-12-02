<?php

namespace App\Service;

use App\Entity\TypeTicket;
use App\Repository\TypeTicketRepository;
use Symfony\Component\HttpFoundation\RequestStack;

class CartService
{
    private const SESSION_KEY = 'eventhub_cart';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly TypeTicketRepository $typeTicketRepository,
    ) {
    }

    /**
     * @return array<int, int>
     */
    public function getRawCart(): array
    {
        return $this->requestStack->getSession()->get(self::SESSION_KEY, []);
    }

    public function add(int $typeTicketId, int $quantity = 1): void
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('La quantité doit être supérieure à zéro.');
        }

        $typeTicket = $this->typeTicketRepository->find($typeTicketId);
        if (!$typeTicket instanceof TypeTicket) {
            throw new \InvalidArgumentException('Type de billet introuvable.');
        }

        $cart = $this->getRawCart();
        $newQuantity = ($cart[$typeTicketId] ?? 0) + $quantity;

        if (!$typeTicket->verifierDisponibilite($newQuantity)) {
            throw new \DomainException(
                sprintf(
                    'Stock insuffisant pour "%s" (%d places restantes).',
                    $typeTicket->getNom(),
                    $typeTicket->calculerPlacesRestantes()
                )
            );
        }

        $cart[$typeTicketId] = $newQuantity;
        $this->requestStack->getSession()->set(self::SESSION_KEY, $cart);
    }

    public function update(int $typeTicketId, int $quantity): void
    {
        $cart = $this->getRawCart();

        if ($quantity <= 0) {
            unset($cart[$typeTicketId]);
            $this->requestStack->getSession()->set(self::SESSION_KEY, $cart);
            return;
        }

        $typeTicket = $this->typeTicketRepository->find($typeTicketId);
        if (!$typeTicket instanceof TypeTicket) {
            unset($cart[$typeTicketId]);
            $this->requestStack->getSession()->set(self::SESSION_KEY, $cart);
            throw new \InvalidArgumentException('Type de billet introuvable.');
        }

        if (!$typeTicket->verifierDisponibilite($quantity)) {
            throw new \DomainException(
                sprintf(
                    'Stock insuffisant pour "%s" (%d places restantes).',
                    $typeTicket->getNom(),
                    $typeTicket->calculerPlacesRestantes()
                )
            );
        }

        $cart[$typeTicketId] = $quantity;
        $this->requestStack->getSession()->set(self::SESSION_KEY, $cart);
    }

    public function remove(int $typeTicketId): void
    {
        $cart = $this->getRawCart();
        unset($cart[$typeTicketId]);
        $this->requestStack->getSession()->set(self::SESSION_KEY, $cart);
    }

    public function clear(): void
    {
        $this->requestStack->getSession()->remove(self::SESSION_KEY);
    }

    /**
     * @return list<array{typeTicket: TypeTicket, quantity: int, subtotal: float}>
     */
    public function getDetailedCart(): array
    {
        $cart = $this->getRawCart();
        $items = [];
        $cleaned = false;

        foreach ($cart as $id => $quantity) {
            $typeTicket = $this->typeTicketRepository->find($id);
            if (!$typeTicket instanceof TypeTicket) {
                unset($cart[$id]);
                $cleaned = true;
                continue;
            }

            $items[] = [
                'typeTicket' => $typeTicket,
                'quantity' => (int) $quantity,
                'subtotal' => round(((float) $typeTicket->getPrix()) * (int) $quantity, 2),
            ];
        }

        if ($cleaned) {
            $this->requestStack->getSession()->set(self::SESSION_KEY, $cart);
        }

        return $items;
    }

    public function getTotal(): float
    {
        $total = 0.0;
        foreach ($this->getDetailedCart() as $item) {
            $total += $item['subtotal'];
        }

        return round($total, 2);
    }

    public function getCount(): int
    {
        return array_sum($this->getRawCart());
    }
}
