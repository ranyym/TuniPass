<?php

namespace App\Controller\Admin;

use App\Entity\Event;
use App\Form\EventType;
use App\Repository\EventRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/evenements')]
#[IsGranted('ROLE_ADMIN')]
class EventController extends AbstractController
{
    #[Route('', name: 'admin_event_index', methods: ['GET'])]
    public function index(
        Request $request,
        EventRepository $eventRepository,
        PaginatorInterface $paginator,
    ): Response {
        $qb = $eventRepository->createQueryBuilder('e')
            ->leftJoin('e.category', 'c')->addSelect('c')
            ->leftJoin('e.venue', 'v')->addSelect('v')
            ->leftJoin('e.typeTickets', 'tt')->addSelect('tt')
            ->orderBy('e.date', 'DESC');

        $events = $paginator->paginate(
            $qb,
            max(1, $request->query->getInt('page', 1)),
            10
        );

        return $this->render('admin/event/index.html.twig', [
            'events' => $events,
        ]);
    }

    #[Route('/ajouter', name: 'admin_event_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader,
    ): Response {
        $event = new Event();
        $form = $this->createForm(EventType::class, $event, ['is_edit' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $afficheFile */
            $afficheFile = $form->get('afficheFile')->getData();
            if ($afficheFile instanceof UploadedFile) {
                $event->setAffiche($fileUploader->upload($afficheFile));
            }

            /** @var list<UploadedFile>|null $galleryFiles */
            $galleryFiles = $form->get('galleryFiles')->getData();
            if (is_array($galleryFiles) && $galleryFiles !== []) {
                $uploaded = [];
                foreach ($galleryFiles as $galleryFile) {
                    if ($galleryFile instanceof UploadedFile) {
                        $uploaded[] = $fileUploader->upload($galleryFile);
                    }
                }
                $event->setImages($uploaded);
            }

            $entityManager->persist($event);
            $entityManager->flush();

            $this->addFlash('success', 'Événement créé avec succès. Ajoutez maintenant des types de billets.');
            return $this->redirectToRoute('admin_event_show', ['id' => $event->getId()]);
        }

        return $this->render('admin/event/form.html.twig', [
            'form' => $form,
            'event' => $event,
            'isEdit' => false,
        ]);
    }

    #[Route('/{id}', name: 'admin_event_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Event $event): Response
    {
        return $this->render('admin/event/show.html.twig', [
            'event' => $event,
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_event_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        Event $event,
        Request $request,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader,
    ): Response {
        $form = $this->createForm(EventType::class, $event, ['is_edit' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $afficheFile */
            $afficheFile = $form->get('afficheFile')->getData();
            if ($afficheFile instanceof UploadedFile) {
                $fileUploader->remove($event->getAffiche());
                $event->setAffiche($fileUploader->upload($afficheFile));
            }

            /** @var list<UploadedFile>|null $galleryFiles */
            $galleryFiles = $form->get('galleryFiles')->getData();
            if (is_array($galleryFiles) && $galleryFiles !== []) {
                $images = $event->getImages();
                foreach ($galleryFiles as $galleryFile) {
                    if ($galleryFile instanceof UploadedFile) {
                        $images[] = $fileUploader->upload($galleryFile);
                    }
                }
                $event->setImages($images);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Événement mis à jour.');
            return $this->redirectToRoute('admin_event_show', ['id' => $event->getId()]);
        }

        return $this->render('admin/event/form.html.twig', [
            'form' => $form,
            'event' => $event,
            'isEdit' => true,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_event_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        Event $event,
        Request $request,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader,
    ): Response {
        if (!$this->isCsrfTokenValid('delete_event_' . $event->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');
            return $this->redirectToRoute('admin_event_index');
        }

        foreach ($event->getTypeTickets() as $typeTicket) {
            if (!$typeTicket->getTickets()->isEmpty()) {
                $this->addFlash('danger', 'Impossible de supprimer un événement qui possède déjà des billets vendus.');
                return $this->redirectToRoute('admin_event_index');
            }
        }

        $fileUploader->remove($event->getAffiche());
        foreach ($event->getImages() as $image) {
            $fileUploader->remove($image);
        }

        $entityManager->remove($event);
        $entityManager->flush();

        $this->addFlash('success', 'Événement supprimé.');
        return $this->redirectToRoute('admin_event_index');
    }
}
