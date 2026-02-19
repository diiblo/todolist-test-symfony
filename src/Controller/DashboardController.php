<?php

namespace App\Controller;

use App\Repository\ItemRepository;
use App\Repository\TodoRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function home(): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        return $this->redirectToRoute('app_login');
    }

    #[IsGranted('ROLE_USER')]
    #[Route('/dashboard', name: 'app_dashboard', methods: ['GET'])]
    public function index(
        TodoRepository $todoRepository,
        ItemRepository $itemRepository,
        UserRepository $userRepository,
    ): Response {
        return $this->render('dashboard/index.html.twig', [
            'todoCount' => $todoRepository->count([]),
            'itemCount' => $itemRepository->count([]),
            'userCount' => $userRepository->count([]),
        ]);
    }
}
