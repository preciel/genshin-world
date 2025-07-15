<?php

namespace App\Controller;

use App\Entity\ItemCategory;
use App\Form\ItemCategoryType;
use App\Repository\ItemCategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/dashboard/items-categories')]
class ItemCategoryController extends AbstractController {
    public function __construct(private EntityManagerInterface $_em,
                                private ItemCategoryRepository $itemCategoryRepository) {}

    #[Route('', name: 'bo_item_category_index', methods: ['GET'])]
    public function index(): Response {
        $itemsCategories = $this->itemCategoryRepository->findBy(array(), array('sortOrder' => 'ASC'));

        return $this->render('_dashboard/item_category/index.html.twig', array(
            'itemsCategories' => $itemsCategories,
        ));
    }

    //ToDo set form to XHR for errors
    #[Route('/new', name: 'bo_item_category_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $itemCategory = new ItemCategory();
        $form = $this->itemCategoryRepository->getForm('bo_item_category_new', $itemCategory);
        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()) {
            $this->_em->persist($itemCategory);
            $this->_em->flush();

            return $this->redirectToRoute('bo_item_category_index', array(), Response::HTTP_SEE_OTHER);
        }

        $itemsCategories=$this->itemCategoryRepository->findBy(array(), array('sortOrder'=>'ASC'));

        return $this->renderForm('_dashboard/item_category/new.html.twig', array(
            'itemsCategories'=>$itemsCategories,
            'itemCategory'=>$itemCategory,
            'form'=>$form,
        ));
    }

    //ToDo set form to XHR for errors
    #[Route('/category-{id}', name: 'bo_item_category_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, ItemCategory $itemCategory): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $form = $this->itemCategoryRepository->getForm('bo_item_category_edit', $itemCategory);
        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()) {
            $this->_em->flush();

            return $this->redirectToRoute('bo_item_category_index', array(), Response::HTTP_SEE_OTHER);
        }

        $itemsCategories=$this->itemCategoryRepository->findBy(array(), array('sortOrder'=>'ASC'));

        return $this->renderForm('_dashboard/item_category/edit.html.twig', [
            'itemsCategories'=>$itemsCategories,
            'itemCategory'=>$itemCategory,
            'form'=>$form,
        ]);
    }

    #[Route('/delete-{id}', name: 'bo_item_category_delete', methods: ['POST'])]
    public function delete(Request $request, ItemCategory $itemCategory): RedirectResponse {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if($this->isCsrfTokenValid('delete'.$itemCategory->getId(), $request->request->get('_token'))) {
            $this->_em->remove($itemCategory);
            $this->_em->flush();
        }

        return $this->redirectToRoute('bo_item_category_index', array(), Response::HTTP_SEE_OTHER);
    }
}
