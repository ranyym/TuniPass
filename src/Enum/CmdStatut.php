<?php

namespace App\Enum;

enum CmdStatut: string
{
    case EN_ATTENTE = 'en_attente';
    case PAYE = 'paye';
    case ANNULE = 'annule';
    case EXPIRE = 'expire';
    case REMBOURSE = 'rembourse';

    public function label(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::PAYE => 'Payé',
            self::ANNULE => 'Annulé',
            self::EXPIRE => 'Expiré',
            self::REMBOURSE => 'Remboursé',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'bg-warning text-dark',
            self::PAYE => 'bg-success',
            self::ANNULE => 'bg-danger',
            self::EXPIRE => 'bg-secondary',
            self::REMBOURSE => 'bg-info text-dark',
        };
    }

    public function isCancellable(): bool
    {
        return $this === self::EN_ATTENTE || $this === self::PAYE;
    }
}
