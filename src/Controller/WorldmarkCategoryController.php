<?php

namespace App\Controller;

use App\Entity\WorldmarkCategory;
use App\Repository\WorldmarkCategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/dashboard/worldmarks-categories')]
class WorldmarkCategoryController extends AbstractController {
    public function __construct(private EntityManagerInterface $_em,
                                private WorldmarkCategoryRepository $worldmarkCategoryRepository) {}

    #[Route('', name: 'bo_worldmark_category_index', methods: ['GET'])]
    public function index(): Response {
        return $this->render('_dashboard/worldmark_category/index.html.twig', array(
            'worldmarksCategories' => $this->worldmarkCategoryRepository->findBy(array(), array('sortOrder' => 'ASC'))
        ));
    }

    //ToDo set foirm to XHR for errors
    #[Route('/new', name: 'bo_worldmark_category_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $category=new WorldmarkCategory();
        $form=$this->worldmarkCategoryRepository->getForm('bo_worldmark_category_new', $category);
        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()) {
            $this->_em->persist($category);
            $this->_em->flush();

            return $this->redirectToRoute('bo_worldmark_category_index', array(), Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('_dashboard/worldmark_category/new.html.twig', array(
            'worldmarksCategories' => $this->worldmarkCategoryRepository->findBy(array(), array('sortOrder' => 'ASC')),
            'worldmarkCategory'=>$category,
            'form'=>$form,
        ));
    }

    //ToDo set foirm to XHR for errors
    #[Route('/category-{id}', name: 'bo_worldmark_category_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, WorldmarkCategory $worldmarkCategory): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $form=$this->worldmarkCategoryRepository->getForm('bo_worldmark_category_edit', $worldmarkCategory);
        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()) {
            $this->_em->flush();

            return $this->redirectToRoute('bo_worldmark_category_index', array(), Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('_dashboard/worldmark_category/edit.html.twig', array(
            'worldmarksCategories' => $this->worldmarkCategoryRepository->findBy(array(), array('sortOrder' => 'ASC')),
            'worldmarkCategory'=>$worldmarkCategory,
            'form'=>$form,
        ));
    }

    #[Route('/delete-{id}', name: 'bo_worldmark_category_delete', methods: ['POST'])]
    public function delete(Request $request, WorldmarkCategory $worldmarkCategory): RedirectResponse {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if($this->isCsrfTokenValid('delete'.$worldmarkCategory->getId(), $request->request->get('_token'))) {
            $this->_em->remove($worldmarkCategory);
            $this->_em->flush();
        }

        return $this->redirectToRoute('bo_worldmark_category_index', array(), Response::HTTP_SEE_OTHER);
    }
}
