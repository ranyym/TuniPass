<?php

namespace App\Service;

use App\Entity\Order;
use App\Entity\Ticket;
use Dompdf\Dompdf;
use Dompdf\Options;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\SvgWriter;
use Twig\Environment;

class PdfTicketService
{
    public function __construct(
        private readonly Environment $twig,
    ) {
    }

    public function generateTicketPdf(Ticket $ticket): string
    {
        $qrDataUri = $this->buildQrDataUri($ticket);

        $html = $this->twig->render('pdf/ticket.html.twig', [
            'ticket' => $ticket,
            'order' => $ticket->getOrder(),
            'typeTicket' => $ticket->getTypeTicket(),
            'event' => $ticket->getTypeTicket()?->getEvent(),
            'qrDataUri' => $qrDataUri,
        ]);

        return $this->renderPdf($html);
    }

    public function generateOrderTicketsPdf(Order $order): string
    {
        $entries = [];
        foreach ($order->getTickets() as $ticket) {
            $entries[] = [
                'ticket' => $ticket,
                'typeTicket' => $ticket->getTypeTicket(),
                'event' => $ticket->getTypeTicket()?->getEvent(),
                'qrDataUri' => $this->buildQrDataUri($ticket),
            ];
        }

        $html = $this->twig->render('pdf/order_tickets.html.twig', [
            'order' => $order,
            'entries' => $entries,
        ]);

        return $this->renderPdf($html);
    }

    private function buildQrDataUri(Ticket $ticket): string
    {
        $event = $ticket->getTypeTicket()?->getEvent();
        $payload = json_encode([
            'ticket' => $ticket->getNumTicket(),
            'place' => $ticket->getNumPlace(),
            'event' => $event?->getTitre(),
            'order' => $ticket->getOrder()?->getReference(),
            'holder' => $ticket->getOrder()?->getUser()?->getNomComplet(),
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $builder = new Builder(
            writer: new SvgWriter(),
            data: $payload,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 160,
            margin: 6,
        );

        return $builder->build()->getDataUri();
    }

    private function renderPdf(string $html): string
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }
}
