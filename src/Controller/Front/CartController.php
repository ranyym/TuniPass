<?php

namespace App\Controller\Front;

use App\Service\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/panier')]
class CartController extends AbstractController
{
    #[Route('', name: 'app_cart_index', methods: ['GET'])]
    public function index(CartService $cartService): Response
    {
        return $this->render('front/cart/index.html.twig', [
            'items' => $cartService->getDetailedCart(),
            'total' => $cartService->getTotal(),
        ]);
    }

    #[Route('/ajouter/{id}', name: 'app_cart_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function add(int $id, Request $request, CartService $cartService): Response
    {
        $token = (string) $request->request->get('_token');
        if (!$this->isCsrfTokenValid('cart_add_' . $id, $token)) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['error' => 'Jeton CSRF invalide.'], Response::HTTP_FORBIDDEN);
            }
            $this->addFlash('danger', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_cart_index');
        }

        $quantity = max(1, $request->request->getInt('quantity', 1));

        try {
            $cartService->add($id, $quantity);
            $message = 'Billet(s) ajouté(s) au panier.';

            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'message' => $message,
                    'cartCount' => $cartService->getCount(),
                    'cartTotal' => $cartService->getTotal(),
                ]);
            }

            $this->addFlash('success', $message);
        } catch (\InvalidArgumentException|\DomainException $e) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
            }
            $this->addFlash('danger', $e->getMessage());
        }

        $referer = $request->headers->get('referer');
        return $referer ? $this->redirect($referer) : $this->redirectToRoute('app_cart_index');
    }

    #[Route('/modifier/{id}', name: 'app_cart_update', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function update(int $id, Request $request, CartService $cartService): Response
    {
        $token = (string) $request->request->get('_token');
        if (!$this->isCsrfTokenValid('cart_update_' . $id, $token)) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['error' => 'Jeton CSRF invalide.'], Response::HTTP_FORBIDDEN);
            }
            $this->addFlash('danger', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_cart_index');
        }

        $quantity = $request->request->getInt('quantity', 1);

        try {
            $cartService->update($id, $quantity);
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'message' => 'Panier mis à jour.',
                    'cartCount' => $cartService->getCount(),
                    'cartTotal' => $cartService->getTotal(),
                ]);
            }
            $this->addFlash('success', 'Panier mis à jour.');
        } catch (\InvalidArgumentException|\DomainException $e) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
            }
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/supprimer/{id}', name: 'app_cart_remove', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function remove(int $id, Request $request, CartService $cartService): Response
    {
        if ($this->isCsrfTokenValid('cart_remove_' . $id, (string) $request->request->get('_token'))) {
            $cartService->remove($id);
            $this->addFlash('info', 'Article retiré du panier.');
        }

        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/vider', name: 'app_cart_clear', methods: ['POST'])]
    public function clear(Request $request, CartService $cartService): Response
    {
        if ($this->isCsrfTokenValid('cart_clear', (string) $request->request->get('_token'))) {
            $cartService->clear();
            $this->addFlash('info', 'Votre panier a été vidé.');
        }

        return $this->redirectToRoute('app_cart_index');
    }
}
