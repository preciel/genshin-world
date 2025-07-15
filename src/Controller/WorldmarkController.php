<?php

namespace App\Controller;

use App\Entity\Worldmark;
use App\Entity\WorldmarkCategory;
use App\Repository\ItemCategoryRepository;
use App\Repository\MonsterCategoryRepository;
use App\Repository\WorldmarkCategoryRepository;
use App\Repository\WorldmarkRepository;
use App\Service\FileManager;
use Doctrine\ORM\EntityManagerInterface;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\ParamConverter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/dashboard/worldmarks-categories/category-{worldmarkCategoryId}/worldmarks')]
#[ParamConverter(data: 'worldmarkCategory', class: WorldmarkCategory::class, options: ['id' => 'worldmarkCategoryId'])]
class WorldmarkController extends AbstractController {
    public function __construct(private EntityManagerInterface $_em,
                                private FileManager $fileManager,
                                private WorldmarkCategoryRepository $worldmarkCategoryRepository,
                                private ItemCategoryRepository $itemCategoryRepository,
                                private MonsterCategoryRepository $monsterCategoryRepository,
                                private WorldmarkRepository $worldmarkRepository) {}

    #[Route('', name: 'bo_worldmark_index', methods: ['GET'])]
    public function index(WorldmarkCategory $worldmarkCategory): Response {
        $worldmarksCategories = $this->worldmarkCategoryRepository->findBy(array(), array('sortOrder' => 'ASC'));
        $worldmarks = $this->worldmarkRepository->findBy(array('category' => $worldmarkCategory), array('sortOrder' => 'ASC'));

        return $this->render('_dashboard/worldmark/index.html.twig', array(
            'worldmarksCategories' => $worldmarksCategories,
            'worldmarkCategory' => $worldmarkCategory,
            'worldmarks' => $worldmarks,
        ));
    }

    #[Route('/new', name: 'bo_worldmark_new', methods: ['GET', 'POST'])]
    public function new(Request $request, WorldmarkCategory $worldmarkCategory): JsonResponse|Response {
        $this->denyAccessUnlessGranted('ROLE_SENIOR');

        if($request->isMethod('POST') && !$request->isXmlHttpRequest()) {
            throw new NotFoundHttpException("Page not found");
        }

        $worldmark = new Worldmark();
        $worldmark->setCategory($worldmarkCategory);

        $form = $this->worldmarkRepository->getForm('bo_worldmark_new', $worldmarkCategory, $worldmark);
        $form->handleRequest($request);

        if($form->isSubmitted()) {
            if($form->isValid()) {
                if($worldmark->getItem() || $worldmark->getMonster() || $worldmark->getIcon() instanceof UploadedFile) {
                    if($worldmark->getItem()) {
                        $uploadedFile = $this->fileManager->getWorldmarkIconFromEntity($worldmark->getItem());
                    } elseif($worldmark->getMonster()) {
                        $uploadedFile = $this->fileManager->getWorldmarkIconFromEntity($worldmark->getMonster());
                    } elseif($worldmark->getIcon() instanceof UploadedFile) {
                        $uploadedFile = $this->fileManager->uploadWorldmarkIcon($worldmark->getIcon());
                    } else {
                        $uploadedFile = array(
                            'error' => true,
                            'filename' => null,
                            'message' => 'An internal error occurred',
                        );
                    }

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

                    $worldmark->setIcon($uploadedFile['filename']);
                }

                $this->_em->persist($worldmark);
                $this->_em->flush();

                return $this->json(array(
                    '::function' => array(
                        array(
                            'name' => 'redirect',
                            'params' => array(
                                'url' => $this->generateUrl('bo_worldmark_index', array('worldmarkCategoryId' => $worldmarkCategory->getId())),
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

        $worldmarksCategories = $this->worldmarkCategoryRepository->findBy(array(), array('sortOrder' => 'ASC'));

        return $this->renderForm('_dashboard/worldmark/new.html.twig', array(
            'worldmarksCategories' => $worldmarksCategories,
            'worldmarkCategory' => $worldmarkCategory,
            'worldmark' => $worldmark,
            'form' => $form,
        ));
    }

    #[Route('/worldmark-{id}', name: 'bo_worldmark_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, WorldmarkCategory $worldmarkCategory, Worldmark $worldmark): JsonResponse|Response {
        $this->denyAccessUnlessGranted('ROLE_SENIOR');

        if($request->isMethod('POST') && !$request->isXmlHttpRequest()) {
            throw new NotFoundHttpException("Page not found");
        }

        $icon = $worldmark->getIcon();
        $item = $worldmark->getItem();
        $monster = $worldmark->getMonster();

        $form = $this->worldmarkRepository->getForm('bo_worldmark_edit', $worldmarkCategory, $worldmark);
        $form->handleRequest($request);

        if($form->isSubmitted()) {
            if($form->isValid()) {
                if(($worldmark->getItem() && $worldmark->getItem()->getId() !== $item->getId())
                    || ($worldmark->getMonster() && $worldmark->getMonster()->getId() !== $monster->getId())
                    || $worldmark->getIcon() instanceof UploadedFile) {
                    if($worldmark->getItem()) {
                        $uploadedFile = $this->fileManager->getWorldmarkIconFromEntity($worldmark->getItem());
                    } elseif($worldmark->getMonster()) {
                        $uploadedFile = $this->fileManager->getWorldmarkIconFromEntity($worldmark->getMonster());
                    } elseif($worldmark->getIcon() instanceof UploadedFile) {
                        $uploadedFile = $this->fileManager->uploadWorldmarkIcon($worldmark->getIcon());
                    } else {
                        $uploadedFile = array(
                            'error' => true,
                            'filename' => null,
                            'message' => 'An internal error occurred',
                        );
                    }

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
                        $this->fileManager->removeWorldmarkIcon($icon);
                    }

                    $worldmark->setIcon($uploadedFile['filename']);
                } else {
                    $worldmark->setIcon($icon);
                }

                $this->_em->flush();

                return $this->json(array(
                    '::function' => array(
                        array(
                            'name' => 'redirect',
                            'params' => array(
                                'url' => $this->generateUrl('bo_worldmark_index', array('worldmarkCategoryId' => $worldmarkCategory->getId())),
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

        $worldmarksCategories = $this->worldmarkCategoryRepository->findBy(array(), array('sortOrder' => 'ASC'));

        return $this->renderForm('_dashboard/worldmark/edit.html.twig', array(
            'worldmarksCategories' => $worldmarksCategories,
            'worldmarkCategory' => $worldmarkCategory,
            'worldmark' => $worldmark,
            'form' => $form,
        ));
    }

    #[Route('/delete-{id}', name: 'bo_worldmark_delete', methods: ['POST'])]
    public function delete(Request $request, WorldmarkCategory $worldmarkCategory, Worldmark $worldmark): RedirectResponse {
        $this->denyAccessUnlessGranted('ROLE_SENIOR');

        if($this->isCsrfTokenValid('delete'.$worldmark->getId(), $request->request->get('_token'))) {
            if($worldmark->getIcon()) {
                $this->fileManager->removeWorldmarkIcon($worldmark->getIcon());
            }

            $this->_em->remove($worldmark);
            $this->_em->flush();
        }

        return $this->redirectToRoute('bo_worldmark_index', array('worldmarkCategoryId' => $worldmarkCategory->getId()), Response::HTTP_SEE_OTHER);
    }
}
