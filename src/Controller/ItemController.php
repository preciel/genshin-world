<?php

namespace App\Controller;

use App\Entity\Item;
use App\Entity\ItemCategory;
use App\Repository\ItemCategoryRepository;
use App\Repository\ItemRepository;
use App\Repository\WorldmarkRepository;
use App\Service\FileManager;
use Doctrine\ORM\EntityManagerInterface;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\ParamConverter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/dashboard/items-categories/category-{itemCategoryId}/items')]
#[ParamConverter(data: 'itemCategory', class: ItemCategory::class, options: ['id' => 'itemCategoryId'])]
class ItemController extends AbstractController {
    public function __construct(private EntityManagerInterface $_em,
                                private FileManager $fileManager,
                                private ItemCategoryRepository $itemCategoryRepository,
                                private ItemRepository $itemRepository) {}

    #[Route('', name: 'bo_item_index', methods: ['GET'])]
    public function index(ItemCategory $itemCategory): Response {
        $itemsCategories=$this->itemCategoryRepository->findBy(array(), array('sortOrder'=>'ASC'));
        $items=$this->itemRepository->findBy(array('category'=>$itemCategory), array('name'=>'ASC'));

        return $this->render('_dashboard/item/index.html.twig', array(
            'itemsCategories'=>$itemsCategories,
            'itemCategory'=>$itemCategory,
            'items'=>$items,
        ));
    }

    #[Route('/new', name: 'bo_item_new', methods: ['GET', 'POST'])]
    public function new(Request $request, ItemCategory $itemCategory): Response {
        $this->denyAccessUnlessGranted('ROLE_SENIOR');

        if($request->isMethod('POST') && !$request->isXmlHttpRequest()) {
            throw new NotFoundHttpException("Page not found");
        }

        $item=new Item();
        $item->setCategory($itemCategory);

        $form=$this->itemRepository->getForm('bo_item_new', $itemCategory, $item);
        $form->handleRequest($request);

        if($form->isSubmitted()) {
            if($form->isValid()) {
                if($item->getIcon() instanceof UploadedFile) {
                    $uploadedFile=$this->fileManager->uploadItemIcon($item->getIcon());

                    if($uploadedFile['error']) {
                        return $this->json(array(
                            '::function' => array(
                                array(
                                    'name' => 'messageInfo',
                                    'params' => array(
                                        'type' => 'error',
                                        'message' => $uploadedFile['message'],
                                    ),
                                ),
                            ),
                        ));
                    }

                    $item->setIcon($uploadedFile['filename']);
                }

                $this->_em->persist($item);
                $this->_em->flush();

                return $this->json(array(
                    '::function' => array(
                        array(
                            'name' => 'redirect',
                            'params' => array(
                                'url' => $this->generateUrl('bo_item_index', array('itemCategoryId' => $itemCategory->getId())),
                            ),
                        ),
                    ),
                ));
            }

            return $this->json(array(
                '::function' => array(
                    array(
                        'name' => 'messageInfo',
                        'params' => array(
                            'type' => 'error',
                            'message' => 'Invalid form',
                        ),
                    ),
                ),
            ));
        }

        $itemsCategories=$this->itemCategoryRepository->findBy(array(), array('sortOrder'=>'ASC'));

        return $this->renderForm('_dashboard/item/new.html.twig', array(
            'itemsCategories'=>$itemsCategories,
            'itemCategory'=>$itemCategory,
            'item'=>$item,
            'form'=>$form,
        ));
    }

    #[Route('/item-{id}', name: 'bo_item_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, WorldmarkRepository $worldmarkRepository, ItemCategory $itemCategory, Item $item): Response {
        $this->denyAccessUnlessGranted('ROLE_SENIOR');

        if($request->isMethod('POST') && !$request->isXmlHttpRequest()) {
            throw new NotFoundHttpException("Page not found");
        }

        $icon=$item->getIcon();

        $form=$this->itemRepository->getForm('bo_item_edit', $itemCategory, $item);
        $form->handleRequest($request);

        if($form->isSubmitted()) {
            if($form->isValid()) {
                if(!$form->get('removeFile')->getData()) {
                    if($item->getIcon() instanceof UploadedFile) {
                        $uploadedFile=$this->fileManager->uploadItemIcon($item->getIcon());

                        if($uploadedFile['error']) {
                            return $this->json(array(
                                '::function' => array(
                                    array(
                                        'name' => 'messageInfo',
                                        'params' => array(
                                            'type' => 'error',
                                            'message' => $uploadedFile['message'],
                                        ),
                                    ),
                                ),
                            ));
                        }

                        if($icon) {
                            $this->fileManager->removeItemIcon($icon);
                        }

                        $item->setIcon($uploadedFile['filename']);
                        $worldmark = $worldmarkRepository->findOneBy(array('item'=>$item));

                        if($worldmark) {
                            $uploadedFile=$this->fileManager->getWorldmarkIconFromEntity($item);

                            if($uploadedFile['error']) {
                                return $this->json(array(
                                    '::function' => array(
                                        array(
                                            'name' => 'messageInfo',
                                            'params' => array(
                                                'type' => 'error',
                                                'message' => $uploadedFile['message'],
                                            ),
                                        ),
                                    ),
                                ));
                            }

                            if($worldmark->getIcon()) {
                                $this->fileManager->removeWorldmarkIcon($icon);
                            }

                            $worldmark->setIcon($uploadedFile['filename']);
                        }
                    } else {
                        $item->setIcon($icon);
                    }
                } else {
                    $this->fileManager->removeItemIcon($icon);

                    $item->setIcon(null);
                }

                $this->_em->flush();

                return $this->json(array(
                    '::function' => array(
                        array(
                            'name' => 'redirect',
                            'params' => array(
                                'url' => $this->generateUrl('bo_item_index', array('itemCategoryId' => $itemCategory->getId())),
                            ),
                        ),
                    ),
                ));
            }

            return $this->json(array(
                '::function' => array(
                    array(
                        'name' => 'messageInfo',
                        'params' => array(
                            'type' => 'error',
                            'message' => 'Invalid form',
                        ),
                    ),
                ),
            ));
        }

        $itemsCategories=$this->itemCategoryRepository->findBy(array(), array('sortOrder'=>'ASC'));

        return $this->renderForm('_dashboard/item/edit.html.twig', [
            'itemsCategories'=>$itemsCategories,
            'itemCategory'=>$itemCategory,
            'item'=>$item,
            'form'=>$form,
        ]);
    }

    #[Route('/delete-{id}', name: 'bo_item_delete', methods: ['POST'])]
    public function delete(Request $request, ItemCategory $itemCategory, Item $item): RedirectResponse {
        $this->denyAccessUnlessGranted('ROLE_SENIOR');

        if($this->isCsrfTokenValid('delete'.$item->getId(), $request->request->get('_token'))) {
            if($item->getIcon()) {
                $this->fileManager->removeItemIcon($item->getIcon());
            }

            $this->_em->remove($item);
            $this->_em->flush();
        }

        return $this->redirectToRoute('bo_item_index', array('itemCategoryId'=>$itemCategory->getId()), Response::HTTP_SEE_OTHER);
    }
}
