<?php

namespace App\Controller;

use App\Entity\Monster;
use App\Entity\MonsterCategory;
use App\Repository\MonsterCategoryRepository;
use App\Repository\MonsterRepository;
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

#[Route('/dashboard/monsters-categories/category-{monsterCategoryId}/monsters')]
#[ParamConverter(data: 'monsterCategory', class: MonsterCategory::class, options: ['id' => 'monsterCategoryId'])]
class MonsterController extends AbstractController {
    public function __construct(private EntityManagerInterface $_em,
                                private FileManager $fileManager,
                                private MonsterCategoryRepository $monsterCategoryRepository,
                                private MonsterRepository $monsterRepository) {}

    #[Route('', name: 'bo_monster_index', methods: ['GET'])]
    public function index(MonsterCategory $monsterCategory): Response {
        $monstersCategories = $this->monsterCategoryRepository->findBy(array(), array('name' => 'ASC'));
        $monsters = $this->monsterRepository->findBy(array('category' => $monsterCategory), array('name' => 'ASC'));

        return $this->render('_dashboard/monster/index.html.twig', array(
            'monstersCategories' => $monstersCategories,
            'monsterCategory' => $monsterCategory,
            'monsters' => $monsters,
        ));
    }

    #[Route('/new', name: 'bo_monster_new', methods: ['GET', 'POST'])]
    public function new(Request $request, MonsterCategory $monsterCategory): JsonResponse|Response {
        $this->denyAccessUnlessGranted('ROLE_SENIOR');

        if($request->isMethod('POST') && !$request->isXmlHttpRequest()) {
            throw new NotFoundHttpException("Page not found");
        }

        $monstersCategories = $this->monsterCategoryRepository->findBy(array(), array('name' => 'ASC'));

        $monster = new Monster();
        $monster->setCategory($monsterCategory);

        $form = $this->monsterRepository->getForm('bo_monster_new', $monsterCategory, $monster);
        $form->handleRequest($request);

        if($form->isSubmitted()) {
            if($form->isValid()) {
                if($monster->getIcon() instanceof UploadedFile) {
                    $uploadedFile = $this->fileManager->uploadMonsterIcon($monster->getIcon());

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

                    $monster->setIcon($uploadedFile['filename']);
                }

                $this->_em->persist($monster);
                $this->_em->flush();

                return $this->json(array(
                    '::function' => array(
                        array(
                            'name' => 'redirect',
                            'params' => array(
                                'url' => $this->generateUrl('bo_monster_index', array('monsterCategoryId' => $monsterCategory->getId())),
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

        return $this->renderForm('_dashboard/monster/new.html.twig', array(
            'monstersCategories' => $monstersCategories,
            'monsterCategory' => $monsterCategory,
            'monster' => $monster,
            'form' => $form,
        ));
    }

    #[Route('/monster-{id}', name: 'bo_monster_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, MonsterCategory $monsterCategory, Monster $monster): JsonResponse|Response {
        $this->denyAccessUnlessGranted('ROLE_SENIOR');

        if($request->isMethod('POST') && !$request->isXmlHttpRequest()) {
            throw new NotFoundHttpException("Page not found");
        }

        $monstersCategories = $this->monsterCategoryRepository->findBy(array(), array('name' => 'ASC'));

        $icon = $monster->getIcon();

        $form = $this->monsterRepository->getForm('bo_monster_edit', $monsterCategory, $monster);
        $form->handleRequest($request);

        if($form->isSubmitted()) {
            if($form->isValid()) {
                if(!$form->get('removeFile')->getData()) {
                    if($monster->getIcon() instanceof UploadedFile) {
                        $uploadedFile = $this->fileManager->uploadMonsterIcon($monster->getIcon());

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
                            $this->fileManager->removeMonsterIcon($icon);
                        }

                        $monster->setIcon($uploadedFile['filename']);
                    } else {
                        $monster->setIcon($icon);
                    }
                } else {
                    $this->fileManager->removeMonsterIcon($icon);

                    $monster->setIcon(null);
                }

                $this->_em->flush();

                return $this->json(array(
                    '::function' => array(
                        array(
                            'name' => 'redirect',
                            'params' => array(
                                'url' => $this->generateUrl('bo_monster_index', array('monsterCategoryId' => $monsterCategory->getId())),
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

        return $this->renderForm('_dashboard/monster/edit.html.twig', array(
            'monstersCategories' => $monstersCategories,
            'monsterCategory' => $monsterCategory,
            'monster' => $monster,
            'form' => $form,
        ));
    }

    #[Route('/delete-{id}', name: 'bo_monster_delete', methods: ['POST'])]
    public function delete(Request $request, MonsterCategory $monsterCategory, Monster $monster): RedirectResponse {
        $this->denyAccessUnlessGranted('ROLE_SENIOR');

        if($this->isCsrfTokenValid('delete'.$monster->getId(), $request->request->get('_token'))) {
            if($monster->getIcon()) {
                $this->fileManager->removeMonsterIcon($monster->getIcon());
            }

            $this->_em->remove($monster);
            $this->_em->flush();
        }

        return $this->redirectToRoute('bo_monster_index', array('monsterCategoryId' => $monsterCategory->getId()), Response::HTTP_SEE_OTHER);
    }
}
