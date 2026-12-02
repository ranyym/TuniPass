<?php

namespace App\Controller\Front;

use App\Entity\Order;
use App\Entity\Ticket;
use App\Entity\User;
use App\Repository\OrderRepository;
use App\Service\OrderService;
use App\Service\PdfTicketService;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_CLIENT')]
class OrderController extends AbstractController
{
    #[Route('/panier/valider', name: 'app_order_checkout', methods: ['POST'])]
    public function checkout(Request $request, OrderService $orderService): Response
    {
        if (!$this->isCsrfTokenValid('order_checkout', (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_cart_index');
        }

        /** @var User $user */
        $user = $this->getUser();

        try {
            $order = $orderService->createOrderFromCart($user);
            $this->addFlash('success', sprintf('Commande %s confirmée ! Vos billets sont disponibles.', $order->getReference()));

            return $this->redirectToRoute('app_order_show', ['id' => $order->getId()]);
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('app_cart_index');
        }
    }

    #[Route('/commandes', name: 'app_order_index', methods: ['GET'])]
    public function index(Request $request, OrderRepository $orderRepository, PaginatorInterface $paginator): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $qb = $orderRepository->createQueryBuilder('o')
            ->leftJoin('o.tickets', 't')->addSelect('t')
            ->where('o.user = :user')
            ->setParameter('user', $user)
            ->orderBy('o.dateCommande', 'DESC');

        $orders = $paginator->paginate(
            $qb,
            max(1, $request->query->getInt('page', 1)),
            8
        );

        return $this->render('front/order/index.html.twig', [
            'orders' => $orders,
        ]);
    }

    #[Route('/commandes/{id}', name: 'app_order_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Order $order): Response
    {
        $this->assertOrderOwnership($order);

        return $this->render('front/order/show.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/commandes/{id}/annuler', name: 'app_order_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function cancel(Order $order, Request $request, OrderService $orderService): Response
    {
        $this->assertOrderOwnership($order);

        if (!$this->isCsrfTokenValid('order_cancel_' . $order->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_order_show', ['id' => $order->getId()]);
        }

        try {
            $orderService->cancelOrder($order);
            $this->addFlash('success', 'La commande a été annulée et les places ont été libérées.');
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_order_show', ['id' => $order->getId()]);
    }

    #[Route('/commandes/{id}/billets-pdf', name: 'app_order_pdf', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function downloadOrderPdf(Order $order, PdfTicketService $pdfTicketService): Response
    {
        $this->assertOrderOwnership($order);

        if ($order->getStatut()->value === 'annule') {
            $this->addFlash('warning', 'Impossible de télécharger les billets d\'une commande annulée.');
            return $this->redirectToRoute('app_order_show', ['id' => $order->getId()]);
        }

        $pdfContent = $pdfTicketService->generateOrderTicketsPdf($order);

        return new Response($pdfContent, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="billets-%s.pdf"', $order->getReference()),
        ]);
    }

    #[Route('/billets/{id}/pdf', name: 'app_ticket_pdf', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function downloadTicketPdf(Ticket $ticket, PdfTicketService $pdfTicketService): Response
    {
        $order = $ticket->getOrder();
        if ($order === null) {
            throw $this->createNotFoundException('Billet introuvable.');
        }

        $this->assertOrderOwnership($order);

        if ($order->getStatut()->value === 'annule') {
            $this->addFlash('warning', 'Ce billet appartient à une commande annulée.');
            return $this->redirectToRoute('app_order_show', ['id' => $order->getId()]);
        }

        $pdfContent = $pdfTicketService->generateTicketPdf($ticket);

        return new Response($pdfContent, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s.pdf"', $ticket->getNumTicket()),
        ]);
    }

    private function assertOrderOwnership(Order $order): void
    {
        if ($order->getUser() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à cette commande.');
        }
    }
}
