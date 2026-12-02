<?php

namespace App\Tests\Entity;

use App\Entity\Event;
use App\Entity\Order;
use App\Entity\Ticket;
use App\Entity\TypeTicket;
use App\Entity\Venue;
use App\Entity\Zone;
use App\Enum\CmdStatut;
use App\Enum\EventStatut;
use PHPUnit\Framework\TestCase;

class BusinessRulesTest extends TestCase
{
    public function testTypeTicketRemainingSeatsAndAvailability(): void
    {
        $event = (new Event())
            ->setTitre('Concert Test')
            ->setDate(new \DateTime('+5 days'))
            ->setStatut(EventStatut::EN_COURS);

        $typeTicket = (new TypeTicket())
            ->setNom('VIP')
            ->setPrix('100.00')
            ->setQuantiteTotale(10)
            ->setTotalVendu(7)
            ->setEvent($event);

        $this->assertSame(3, $typeTicket->calculerPlacesRestantes());
        $this->assertTrue($typeTicket->verifierDisponibilite(3));
        $this->assertFalse($typeTicket->verifierDisponibilite(4));
        $this->assertFalse($typeTicket->verifierDisponibilite(0));
    }

    public function testCancelledOrFinishedTuniPassNotReservable(): void
    {
        $event = (new Event())
            ->setTitre('Concert Annulé')
            ->setDate(new \DateTime('+5 days'))
            ->setStatut(EventStatut::ANNULE);

        $typeTicket = (new TypeTicket())
            ->setNom('Standard')
            ->setPrix('50.00')
            ->setQuantiteTotale(20)
            ->setEvent($event);

        $this->assertFalse($typeTicket->verifierDisponibilite(1));

        $event->setStatut(EventStatut::TERMINE);
        $this->assertFalse($typeTicket->verifierDisponibilite(1));
    }

    public function testOrderTotalCalculationAndCancellationRules(): void
    {
        $futureEvent = (new Event())
            ->setTitre('Conférence Future')
            ->setDate(new \DateTime('+10 days'))
            ->setStatut(EventStatut::EN_COURS);

        $tt = (new TypeTicket())
            ->setNom('Pass')
            ->setPrix('45.50')
            ->setQuantiteTotale(50)
            ->setEvent($futureEvent);

        $order = new Order();
        $t1 = (new Ticket())->setTypeTicket($tt)->setPrixUnitaire('45.50')->setNumPlace('Z1-001');
        $t2 = (new Ticket())->setTypeTicket($tt)->setPrixUnitaire('45.50')->setNumPlace('Z1-002');
        $order->addTicket($t1)->addTicket($t2);

        $order->valider();
        $this->assertSame('91.00', $order->getMontantTotal());
        $this->assertSame(CmdStatut::PAYE, $order->getStatut());
        $this->assertTrue($order->isCancellable());

        $futureEvent->setStatut(EventStatut::TERMINE);
        $this->assertFalse($order->isCancellable());
    }

    public function testVenueZoneCapacityTracking(): void
    {
        $venue = (new Venue())->setNom('Salle')->setAdresse('Rue 1')->setVille('Tunis')->setCapaciteMax(100);
        $z1 = (new Zone())->setNom('Z1')->setCapacite(60);
        $z2 = (new Zone())->setNom('Z2')->setCapacite(40);
        $venue->addZone($z1)->addZone($z2);

        $this->assertSame(100, $venue->getCapaciteZonesUtilisee());
        $this->assertSame(60, $venue->getCapaciteZonesUtilisee($z2));
    }
}
