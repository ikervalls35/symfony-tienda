<?php

namespace App\Controller;

use App\Service\CartService;
use App\Service\ProductService;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

#[Route(path: '/cart')]
class CartController extends AbstractController
{
    private $repository;
    private $cart;
    private $productsService;

    // Symfony inyecta las dependencias automáticamente
    public function __construct(ProductRepository $repository, CartService $cart, ProductService $productsService)
    {
        $this->repository = $repository;
        $this->cart = $cart;
        $this->productsService = $productsService;
    }

    #[Route('/{id}', name: 'cart_get', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function cart_get(Request $request, int $id): JsonResponse
    {
        $product = $this->productsService->getProduct($id);

        if (!$product) {
            return new JsonResponse([], JsonResponse::HTTP_NOT_FOUND);
        }

        $data = $this->productsService->toCartItem($product);

        return new JsonResponse($data, JsonResponse::HTTP_OK);
    }

    #[Route('/add/{id}', name: 'cart_add', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function cart_add(Request $request, ?int $id = null): JsonResponse
    {
        $id = $id ?? $request->request->getInt('id', -1);

        $product = $this->productsService->getProduct($id);

        if (!$product) {
            return new JsonResponse([], JsonResponse::HTTP_NOT_FOUND);
        }

        $this->cart->add($id, 1);

        // Convertimos a JSON
        $data = $this->productsService->toCartItem($product);

        return $this->json($data, JsonResponse::HTTP_CREATED, [
            'Location' => $this->generateUrl('cart_get', ['id' => $id])
        ]);
    }
}