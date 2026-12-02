<?php

namespace App\Enum;

enum EventStatut: string
{
    case ANNULE = 'annule';
    case REPORTE = 'reporte';
    case EN_COURS = 'en_cours';
    case TERMINE = 'termine';

    public function label(): string
    {
        return match ($this) {
            self::ANNULE => 'Annulé',
            self::REPORTE => 'Reporté',
            self::EN_COURS => 'En cours',
            self::TERMINE => 'Terminé',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::ANNULE => 'bg-danger',
            self::REPORTE => 'bg-warning text-dark',
            self::EN_COURS => 'bg-success',
            self::TERMINE => 'bg-secondary',
        };
    }

    public function isReservable(): bool
    {
        return $this === self::EN_COURS || $this === self::REPORTE;
    }
}
