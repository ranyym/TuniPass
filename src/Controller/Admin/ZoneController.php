<?php

namespace App\Controller\Admin;

use App\Entity\Zone;
use App\Form\ZoneType;
use App\Repository\ZoneRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/zones')]
#[IsGranted('ROLE_ADMIN')]
class ZoneController extends AbstractController
{
    #[Route('', name: 'admin_zone_index', methods: ['GET'])]
    public function index(ZoneRepository $zoneRepository): Response
    {
        return $this->render('admin/zone/index.html.twig', [
            'zones' => $zoneRepository->createQueryBuilder('z')
                ->leftJoin('z.venue', 'v')->addSelect('v')
                ->orderBy('v.nom', 'ASC')
                ->addOrderBy('z.nom', 'ASC')
                ->getQuery()
                ->getResult(),
        ]);
    }

    #[Route('/ajouter', name: 'admin_zone_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $zone = new Zone();
        $form = $this->createForm(ZoneType::class, $zone);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($zone);
            $entityManager->flush();

            $this->addFlash('success', 'Zone créée avec succès.');
            return $this->redirectToRoute('admin_zone_index');
        }

        return $this->render('admin/zone/form.html.twig', [
            'form' => $form,
            'zone' => $zone,
            'isEdit' => false,
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_zone_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Zone $zone, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ZoneType::class, $zone);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Zone mise à jour.');
            return $this->redirectToRoute('admin_zone_index');
        }

        return $this->render('admin/zone/form.html.twig', [
            'form' => $form,
            'zone' => $zone,
            'isEdit' => true,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_zone_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Zone $zone, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete_zone_' . $zone->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');
            return $this->redirectToRoute('admin_zone_index');
        }

        if (!$zone->getTypeTickets()->isEmpty()) {
            $this->addFlash('danger', 'Impossible de supprimer une zone utilisée par des types de billets.');
            return $this->redirectToRoute('admin_zone_index');
        }

        $entityManager->remove($zone);
        $entityManager->flush();

        $this->addFlash('success', 'Zone supprimée.');
        return $this->redirectToRoute('admin_zone_index');
    }
}
