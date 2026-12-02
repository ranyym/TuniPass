<?php

namespace App\Controller\Front;

use App\Repository\CategoryRepository;
use App\Repository\EventRepository;
use App\Repository\VenueRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(
        Request $request,
        EventRepository $eventRepository,
        CategoryRepository $categoryRepository,
        VenueRepository $venueRepository,
        PaginatorInterface $paginator,
    ): Response {
        $filters = [
            'q' => $request->query->get('q'),
            'category' => $request->query->get('category'),
            'ville' => $request->query->get('ville'),
            'date' => $request->query->get('date'),
            'maxPrice' => $request->query->get('maxPrice'),
        ];

        $queryBuilder = $eventRepository->createCatalogQueryBuilder($filters);
        $events = $paginator->paginate(
            $queryBuilder,
            max(1, $request->query->getInt('page', 1)),
            6
        );

        $viewData = [
            'events' => $events,
            'categories' => $categoryRepository->findBy([], ['nom' => 'ASC']),
            'villes' => $venueRepository->findDistinctCities(),
            'filters' => $filters,
        ];

        if ($request->isXmlHttpRequest()) {
            return $this->render('front/home/_catalog_grid.html.twig', $viewData);
        }

        return $this->render('front/home/index.html.twig', $viewData);
    }
}
