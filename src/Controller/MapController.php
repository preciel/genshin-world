<?php

namespace App\Controller;

use App\Entity\Grid;
use App\Entity\Map;
use App\Repository\MapRepository;
use App\Service\FileManager;
use Doctrine\ORM\EntityManagerInterface;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\ParamConverter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/dashboard/grid/cell-{cellId}/maps')]
#[ParamConverter(data: 'cell', class: Grid::class, options: ['id' => 'cellId'])]
class MapController extends AbstractController {
    public function __construct(private EntityManagerInterface $_em,
                                private FileManager $fileManager,
                                private MapRepository $mapRepository) {}

    #[Route('/new', name: 'bo_map_new', methods: ['POST'])]
    public function new(Request $request, Grid $cell): JsonResponse {
        if($request->isXmlHttpRequest()) {
            $map = new Map();
            $map->setGrid($cell);

            $form = $this->mapRepository->getForm('bo_map_new', $cell, $map);
            $form->handleRequest($request);

            if($form->isSubmitted()) {
                if($form->isValid()) {
                    if($map->getFile() instanceof UploadedFile) {
                        $uploadedFile = $this->fileManager->uploadMapFile($map->getFile());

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

                        $map->setFile($uploadedFile['filename']);

                        $this->_em->persist($map);
                        $this->_em->flush();

                        return $this->json(array(
                            '::function' => array(
                                array(
                                    'name' => 'messageInfo',
                                    'params' => array(
                                        'type' => 'success',
                                        'message' => 'Map updated',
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
                                    'message' => 'No file found or uploaded',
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

            return $this->json(array(
                '::function' => array(
                    array(
                        'name' => 'messageInfo',
                        'params' => array(
                            'type' => 'error',
                            'message' => 'No form submitted',
                        ),
                    ),
                ),
            ));
        }

        throw $this->createNotFoundException();
    }

    #[Route('/map-{id}', name: 'bo_map_edit', methods: ['POST'])]
    public function edit(Request $request, Grid $cell, Map $map): JsonResponse {
        if($request->isXmlHttpRequest()) {
            $file = $map->getFile();

            $form = $this->mapRepository->getForm('bo_map_edit', $cell, $map);
            $form->handleRequest($request);

            if($form->isSubmitted()) {
                if($form->isValid()) {
                    if($map->getFile() instanceof UploadedFile) {
                        $uploadedFile=$this->fileManager->uploadMapFile($map->getFile());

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

                        $map->setFile($uploadedFile['filename']);
                        $this->fileManager->removeMapFile($file);

                        $this->_em->flush();

                        return $this->json(array(
                            '::function' => array(
                                array(
                                    'name' => 'messageInfo',
                                    'params' => array(
                                        'type' => 'success',
                                        'message' => 'Map updated',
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
                                    'message' => 'No file found or uploaded',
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

            return $this->json(array(
                '::function' => array(
                    array(
                        'name' => 'messageInfo',
                        'params' => array(
                            'type' => 'error',
                            'message' => 'No form submitted',
                        ),
                    ),
                ),
            ));
        }

        throw $this->createNotFoundException();
    }
}
