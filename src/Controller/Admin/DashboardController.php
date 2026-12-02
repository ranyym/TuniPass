<?php

namespace App\Controller\Admin;

use App\Enum\CmdStatut;
use App\Repository\CategoryRepository;
use App\Repository\EventRepository;
use App\Repository\OrderRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractController
{
    #[Route('', name: 'admin_dashboard', methods: ['GET'])]
    public function index(
        EventRepository $eventRepository,
        UserRepository $userRepository,
        OrderRepository $orderRepository,
        CategoryRepository $categoryRepository,
    ): Response {
        $events = $eventRepository->findAllWithRelations();
        $totalEvents = count($events);
        $totalClients = $userRepository->countClients();
        $totalOrders = $orderRepository->count([]);
        $totalRevenue = $orderRepository->getTotalRevenue();

        $totalTicketsSold = 0;
        $eventStats = [];
        foreach ($events as $event) {
            $sold = $event->getTotalVendu();
            $totalTicketsSold += $sold;
            $eventStats[] = [
                'id' => $event->getId(),
                'titre' => $event->getTitre(),
                'vendus' => $sold,
                'capacite' => $event->getTotalPlaces(),
                'taux' => $event->getTauxRemplissage(),
                'statut' => $event->getStatut(),
            ];
        }

        usort($eventStats, static fn (array $a, array $b): int => $b['vendus'] <=> $a['vendus']);
        $topEvents = array_slice($eventStats, 0, 5);

        $ticketsByCategory = $categoryRepository->getTicketsSoldByCategory();
        $monthlyRevenue = $orderRepository->getMonthlyRevenue(6);

        $rawStatusCounts = $orderRepository->countByStatus();
        $statusChartData = [];
        foreach (CmdStatut::cases() as $status) {
            $statusChartData[] = [
                'label' => $status->label(),
                'count' => $rawStatusCounts[$status->value] ?? 0,
            ];
        }

        $recentOrders = $orderRepository->findBy([], ['dateCommande' => 'DESC'], 6);

        return $this->render('admin/dashboard/index.html.twig', [
            'totalEvents' => $totalEvents,
            'totalClients' => $totalClients,
            'totalOrders' => $totalOrders,
            'totalRevenue' => $totalRevenue,
            'totalTicketsSold' => $totalTicketsSold,
            'topEvents' => $topEvents,
            'ticketsByCategory' => $ticketsByCategory,
            'monthlyRevenue' => $monthlyRevenue,
            'statusChartData' => $statusChartData,
            'recentOrders' => $recentOrders,
        ]);
    }
}
