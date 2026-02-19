<?php

namespace App\Controller;

use App\Entity\Item;
use App\Entity\Todo;
use App\Form\ItemType;
use App\Repository\ItemRepository;
use App\Service\EmailSenderService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/item')]
final class ItemController extends AbstractController
{

    public function __construct(
       private EmailSenderService $emailSenderService
    ){}
    #[Route(name: 'app_item_index', methods: ['GET'])]
    public function index(ItemRepository $itemRepository): Response
    {
        return $this->render('item/index.html.twig', [
            'items' => $itemRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_item_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $item = new Item();
        $form = $this->createForm(ItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var Item $newItem */
            $newItem = $form->getData();

            $todo = $newItem->getTodo();

            if ($todo) {
                // --- RÈGLE 1 : Limite de 10 items ---
                if ($todo->getItems()->count() >= 10) {
                    $this->addFlash('error', 'La Todo liste est pleine (max 10 items).');

                    return $this->redirectToRoute('app_item_new', [], Response::HTTP_SEE_OTHER);
                }
                if ($todo->getItems()->count() == 8) {
                    $this->emailSenderService->sendEmail("
                        Limite atteinte pour votre Todo.
                        Vous avez atteint 8 items dans votre Todo. Vous ne pouvez en ajouter que 2 de plus."
                    );
                }

                // --- RÈGLE 2 : Délai de 30 secondes ---
                $lastItem = $todo->getItems()->last();

                if ($lastItem) {
                    $now = time();
                    $lastItemTime = $lastItem->getCreatedAt()->getTimestamp();

                    if (($now - $lastItemTime) < 30) {
                        $secondsWait = 30 - ($now - $lastItemTime);
                        $this->addFlash('error', sprintf("Vous devez attendre encore %d secondes.", $secondsWait));
                        return $this->redirectToRoute('app_item_new', [], Response::HTTP_SEE_OTHER);
                    }
                }
            }
            $newItem->setCreatedAt(new \DateTimeImmutable());

            $entityManager->persist($newItem);
            $entityManager->flush();

            $this->addFlash('success', 'Item ajouté avec succès !');
            return $this->redirectToRoute('app_item_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('item/new.html.twig', [
            'item' => $item,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_item_show', methods: ['GET'])]
    public function show(Item $item): Response
    {
        return $this->render('item/show.html.twig', [
            'item' => $item,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_item_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Item $item, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_item_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('item/edit.html.twig', [
            'item' => $item,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_item_delete', methods: ['POST'])]
    public function delete(Request $request, Item $item, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$item->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($item);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_item_index', [], Response::HTTP_SEE_OTHER);
    }
}
