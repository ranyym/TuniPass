<?php

namespace App\Controller\Admin;

use App\Entity\Order;
use App\Enum\CmdStatut;
use App\Repository\OrderRepository;
use App\Service\OrderService;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/commandes')]
#[IsGranted('ROLE_ADMIN')]
class OrderController extends AbstractController
{
    #[Route('', name: 'admin_order_index', methods: ['GET'])]
    public function index(
        Request $request,
        OrderRepository $orderRepository,
        PaginatorInterface $paginator,
    ): Response {
        $statutFilter = $request->query->get('statut');

        $qb = $orderRepository->createQueryBuilder('o')
            ->leftJoin('o.user', 'u')->addSelect('u')
            ->leftJoin('o.tickets', 't')->addSelect('t')
            ->orderBy('o.dateCommande', 'DESC');

        if ($statutFilter && CmdStatut::tryFrom($statutFilter) !== null) {
            $qb->where('o.statut = :statut')
                ->setParameter('statut', CmdStatut::from($statutFilter));
        }

        $orders = $paginator->paginate(
            $qb,
            max(1, $request->query->getInt('page', 1)),
            10
        );

        return $this->render('admin/order/index.html.twig', [
            'orders' => $orders,
            'statuses' => CmdStatut::cases(),
            'currentStatus' => $statutFilter,
        ]);
    }

    #[Route('/{id}', name: 'admin_order_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Order $order): Response
    {
        return $this->render('admin/order/show.html.twig', [
            'order' => $order,
            'statuses' => CmdStatut::cases(),
        ]);
    }

    #[Route('/{id}/statut', name: 'admin_order_status', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function updateStatus(Order $order, Request $request, OrderService $orderService): Response
    {
        if (!$this->isCsrfTokenValid('admin_order_status_' . $order->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');
            return $this->redirectToRoute('admin_order_show', ['id' => $order->getId()]);
        }

        $newStatus = CmdStatut::tryFrom((string) $request->request->get('statut'));
        if ($newStatus === null) {
            $this->addFlash('danger', 'Statut invalide.');
            return $this->redirectToRoute('admin_order_show', ['id' => $order->getId()]);
        }

        try {
            $orderService->updateStatus($order, $newStatus);
            $this->addFlash('success', sprintf('Statut mis à jour vers "%s".', $newStatus->label()));
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('admin_order_show', ['id' => $order->getId()]);
    }
}
