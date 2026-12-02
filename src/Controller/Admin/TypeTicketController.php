<?php

namespace App\Controller\Admin;

use App\Entity\Event;
use App\Entity\TypeTicket;
use App\Form\TypeTicketType;
use App\Repository\EventRepository;
use App\Repository\TypeTicketRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/types-billets')]
#[IsGranted('ROLE_ADMIN')]
class TypeTicketController extends AbstractController
{
    #[Route('', name: 'admin_typeticket_index', methods: ['GET'])]
    public function index(TypeTicketRepository $typeTicketRepository): Response
    {
        return $this->render('admin/type_ticket/index.html.twig', [
            'typeTickets' => $typeTicketRepository->createQueryBuilder('tt')
                ->leftJoin('tt.event', 'e')->addSelect('e')
                ->leftJoin('tt.zone', 'z')->addSelect('z')
                ->leftJoin('z.venue', 'v')->addSelect('v')
                ->orderBy('e.date', 'DESC')
                ->addOrderBy('tt.prix', 'ASC')
                ->getQuery()
                ->getResult(),
        ]);
    }

    #[Route('/ajouter', name: 'admin_typeticket_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EventRepository $eventRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $typeTicket = new TypeTicket();
        $fixedEvent = null;

        $eventId = $request->query->getInt('event_id');
        if ($eventId > 0) {
            $fixedEvent = $eventRepository->find($eventId);
            if ($fixedEvent instanceof Event) {
                $typeTicket->setEvent($fixedEvent);
            }
        }

        $form = $this->createForm(TypeTicketType::class, $typeTicket, [
            'event' => $fixedEvent,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($typeTicket);
            $entityManager->flush();

            $this->addFlash('success', 'Type de billet ajouté avec succès.');

            if ($fixedEvent instanceof Event) {
                return $this->redirectToRoute('admin_event_show', ['id' => $fixedEvent->getId()]);
            }

            return $this->redirectToRoute('admin_typeticket_index');
        }

        return $this->render('admin/type_ticket/form.html.twig', [
            'form' => $form,
            'typeTicket' => $typeTicket,
            'fixedEvent' => $fixedEvent,
            'isEdit' => false,
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_typeticket_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        TypeTicket $typeTicket,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $form = $this->createForm(TypeTicketType::class, $typeTicket, [
            'event' => $typeTicket->getEvent(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Type de billet mis à jour.');
            return $this->redirectToRoute('admin_typeticket_index');
        }

        return $this->render('admin/type_ticket/form.html.twig', [
            'form' => $form,
            'typeTicket' => $typeTicket,
            'fixedEvent' => $typeTicket->getEvent(),
            'isEdit' => true,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_typeticket_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        TypeTicket $typeTicket,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        if (!$this->isCsrfTokenValid('delete_typeticket_' . $typeTicket->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');
            return $this->redirectToRoute('admin_typeticket_index');
        }

        if (!$typeTicket->getTickets()->isEmpty()) {
            $this->addFlash('danger', 'Impossible de supprimer un type de billet ayant déjà des tickets émis.');
            return $this->redirectToRoute('admin_typeticket_index');
        }

        $entityManager->remove($typeTicket);
        $entityManager->flush();

        $this->addFlash('success', 'Type de billet supprimé.');
        return $this->redirectToRoute('admin_typeticket_index');
    }
}
