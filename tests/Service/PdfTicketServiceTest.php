<?php

namespace App\Tests\Service;

use App\Entity\Event;
use App\Entity\Order;
use App\Entity\Ticket;
use App\Entity\TypeTicket;
use App\Entity\User;
use App\Entity\Venue;
use App\Entity\Zone;
use App\Service\PdfTicketService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class PdfTicketServiceTest extends KernelTestCase
{
    public function testGenerateTicketPdfOutputsValidPdfHeader(): void
    {
        self::bootKernel();

        /** @var PdfTicketService $pdfService */
        $pdfService = self::getContainer()->get(PdfTicketService::class);

        $venue = (new Venue())->setNom('Palais')->setAdresse('Av. M5')->setVille('Tunis')->setCapaciteMax(500);
        $zone = (new Zone())->setNom('VIP')->setCapacite(100)->setVenue($venue);
        $event = (new Event())->setTitre('Concert Symphonique')->setDescription('Desc')->setDate(new \DateTime('+7 days'))->setVenue($venue);
        $tt = (new TypeTicket())->setNom('VIP')->setPrix('100.00')->setQuantiteTotale(50)->setEvent($event)->setZone($zone);
        $user = (new User())->setEmail('test@example.com')->setNom('Ferjaoui')->setPrenom('Ranim');

        $order = (new Order())->setUser($user);
        $ticket = (new Ticket())->setTypeTicket($tt)->setPrixUnitaire('100.00')->setNumPlace('VIP1-001');
        $order->addTicket($ticket);
        $order->valider();

        $pdf = $pdfService->generateTicketPdf($ticket);
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));
    }
}
