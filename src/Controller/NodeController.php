<?php

namespace App\Controller;

use App\Entity\Grid;
use App\Entity\Node;
use App\Entity\Worldmark;
use App\Repository\NodeRepository;
use App\Service\FileManager;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\ParamConverter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/dashboard/grid-{gridId}/worldmark-{worldmarkId}/nodes')]
#[ParamConverter(data: 'grid', class: Grid::class, options: ['id' => 'gridId'])]
#[ParamConverter(data: 'worldmark', class: Worldmark::class, options: ['id' => 'worldmarkId'])]
class NodeController extends AbstractController {
    public function __construct(private EntityManagerInterface $_em,
                                private FileManager $fileManager,
                                private NodeRepository $nodeRepository) {}

    #[Route('/new', name: 'bo_node_new', methods: ['POST'])]
    public function new(Request $request, Grid $grid, Worldmark $worldmark): JsonResponse {
        if($request->isXmlHttpRequest()) {
            if($this->isGranted('ROLE_CONTRIBUTOR')) {
                $node = new Node();
                $node->setGrid($grid)
                     ->setWorldmark($worldmark);

                $form = $this->nodeRepository->getForm('bo_node_new', $grid, $worldmark, $node);
                $form->handleRequest($request);

                if($form->isSubmitted()) {
                    if($form->isValid()) {
                        $errors = array();
                        $uploadedFiles = array();
                        $screenshotSetMethods = array('setScreenshotA', 'setScreenshotB', 'setScreenshotC', 'setScreenshotD', 'setScreenshotE');
                        $screenshotGetMethods = array('getScreenshotA', 'getScreenshotB', 'getScreenshotC', 'getScreenshotD', 'getScreenshotE');

                        foreach($screenshotSetMethods as $key => $method) {
                            if(is_callable(array($node, $method)) && is_callable(array($node, $screenshotGetMethods[$key]))) {
                                $uploadedFiles[$method] = ($node->{$screenshotGetMethods[$key]}() instanceof UploadedFile)
                                    ? $this->fileManager->uploadScreenshot($node->{$screenshotGetMethods[$key]}())
                                    : null;
                            }
                        }

                        foreach($uploadedFiles as $method => $uploadedFile) {
                            if($uploadedFile) {
                                if($uploadedFile['error']) {
                                    $errors[] = $uploadedFile['message'];
                                } elseif(is_callable(array($node, $method))) {
                                    $node->$method($uploadedFile['filename']);
                                }
                            }
                        }

                        if(count($errors)) {
                            $messages = array();

                            foreach($screenshotGetMethods as $method) {
                                if(is_callable(array($node, $method)) && is_string($node->$method())) {
                                    $this->fileManager->removeScreenshot($node->$method());
                                }
                            }

                            foreach($errors as $error) {
                                $messages[] = array(
                                    'name' => 'messageInfo',
                                    'params' => array(
                                        'type' => 'error',
                                        'message' => $error,
                                    ),
                                );
                            }

                            return $this->json(array('::function' => $messages));
                        }

                        $this->_em->persist($node);
                        $this->_em->flush();

                        return $this->json(array(
                            '::function' => array(
                                array(
                                    'name'=>'paq_event',
                                    'params' => array(
                                        'type' => 'trackEvent',
                                        'name' => "Contribution: Nodes",
                                        'value' => "Nodes created by {$this->getUser()->getUserIdentifier()}",
                                    ),
                                ),
                                array(
                                    'name' => 'paq_event',
                                    'params' => array(
                                        'type' => 'trackEvent',
                                        'name' => "Contribution: {$node->getWorldmark()->getCategory()->getName()} nodes category",
                                        'value' => "Nodes created by {$this->getUser()->getUserIdentifier()}",
                                    ),
                                ),
                                array(
                                    'name' => 'paq_event',
                                    'params' => array(
                                        'type' => 'trackEvent',
                                        'name' => "Contribution: {$node->getGrid()->getRegion()->getName()} nodes log",
                                        'value' => "[{$node->getModifiedAt()->format('Y-m-d H:i:s')}] Node {$node->getId()} was created by {$this->getUser()->getUserIdentifier()}",
                                    ),
                                ),
                                array(
                                    'name' => 'node_validateForm',
                                    'params' => array(
                                        'gridId' => $grid->getId(),
                                        'htmlString' => $this->renderView('woldmap/_node.html.twig', array(
                                            'grid' => $grid,
                                            'worldmark' => $worldmark,
                                            'node' => $node,
                                            'directRender'=>true,
                                        )),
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
                            'name' => 'node_loadForm',
                            'params' => array(
                                'gridId' => $grid->getId(),
                                'coordinate' => array('x' => '50', 'y' => '50'),
                                'htmlString' => $this->renderView('_dashboard/node/_form.html.twig', array(
                                    'grid' => $grid,
                                    'worldmark' => $worldmark,
                                    'node' => $node,
                                    'form' => $form->createView(),
                                )),
                                'nodeId' => null,
                            ),
                        ),
                    ),
                ));
            }

            return $this->json(array('error' => 'Not found'), 404);
        }

        throw $this->createNotFoundException();
    }

    #[Route('/node-{id}', name: 'bo_node_edit', methods: ['POST'])]
    public function edit(Request $request, Grid $grid, Worldmark $worldmark, Node $node): JsonResponse {
        if($request->isXmlHttpRequest()) {
            if($this->isGranted('ROLE_CONTRIBUTOR')) {
                $screenshots = array(
                    'ScreenshotA' => $node->getScreenshotA(),
                    'ScreenshotB' => $node->getScreenshotB(),
                    'ScreenshotC' => $node->getScreenshotC(),
                    'ScreenshotD' => $node->getScreenshotD(),
                    'ScreenshotE' => $node->getScreenshotE(),
                );

                $form = $this->nodeRepository->getForm('bo_node_edit', $grid, $worldmark, $node);
                $form->handleRequest($request);

                if($form->isSubmitted()) {
                    if($form->isValid()) {
                        $errors = array();
                        $uploadedFiles = array();
                        $screenshotSetMethods = array('setScreenshotA', 'setScreenshotB', 'setScreenshotC', 'setScreenshotD', 'setScreenshotE');
                        $screenshotGetMethods = array('getScreenshotA', 'getScreenshotB', 'getScreenshotC', 'getScreenshotD', 'getScreenshotE');

                        foreach($screenshotSetMethods as $key => $method) {
                            if(is_callable(array($node, $method)) && is_callable(array($node, $screenshotGetMethods[$key]))) {
                                $uploadedFiles[$method] = ($node->{$screenshotGetMethods[$key]}() instanceof UploadedFile)
                                    ? $this->fileManager->uploadScreenshot($node->{$screenshotGetMethods[$key]}())
                                    : null;
                            }
                        }

                        foreach($uploadedFiles as $method => $uploadedFile) {
                            if($uploadedFile) {
                                if($uploadedFile['error']) {
                                    $errors[] = $uploadedFile['message'];
                                } elseif(is_callable(array($node, $method))) {
                                    $node->$method($uploadedFile['filename']);
                                }
                            }
                        }

                        if(count($errors)) {
                            $messages = array();

                            foreach($screenshotGetMethods as $method) {
                                if(is_callable(array($node, $method)) && is_string($node->$method())) {
                                    $this->fileManager->removeScreenshot($node->$method());
                                }
                            }

                            foreach($errors as $error) {
                                $messages[] = array(
                                    'name' => 'messageInfo',
                                    'params' => array(
                                        'type' => 'error',
                                        'message' => $error,
                                    ),
                                );
                            }

                            return $this->json(array('::function' => $messages));
                        }

                        foreach($screenshotGetMethods as $key => $method) {
                            if(is_callable(array($node, $method))
                                && is_callable(array($node, $screenshotSetMethods[$key]))
                                && $node->$method() === null) {
                                $node->{$screenshotSetMethods[$key]}($screenshots[substr($method, 3)]);
                            }
                        }

                        $this->_em->persist($node);
                        $this->_em->flush();

                        return $this->json(array(
                            '::function' => array(
                                array(
                                    'name' => 'paq_event',
                                    'params' => array(
                                        'type' => 'trackEvent',
                                        'name' => "Contribution: Nodes",
                                        'value' => "Nodes edited by {$this->getUser()->getUserIdentifier()}",
                                    ),
                                ),
                                array(
                                    'name'=>'paq_event',
                                    'params' => array(
                                        'type' => 'trackEvent',
                                        'name' => "Contribution: {$node->getWorldmark()->getCategory()->getName()} nodes category",
                                        'value' => "Nodes edited by {$this->getUser()->getUserIdentifier()}",
                                    ),
                                ),
                                array(
                                    'name' => 'paq_event',
                                    'params' => array(
                                        'type' => 'trackEvent',
                                        'name' => "Contribution: {$node->getGrid()->getRegion()->getName()} nodes log",
                                        'value' => "[{$node->getModifiedAt()->format('Y-m-d H:i:s')}] Node {$node->getId()} was edited by {$this->getUser()->getUserIdentifier()}",
                                    ),
                                ),
                                array(
                                    'name' => 'node_validateForm',
                                    'params' => array(
                                        'gridId' => $grid->getId(),
                                        'htmlString' => $this->renderView('woldmap/_node.html.twig', array(
                                            'grid' => $grid,
                                            'worldmark' => $worldmark,
                                            'node' => $node,
                                            'directRender'=>true,
                                        )),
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
                            'name' => 'node_loadForm',
                            'params' => array(
                                'gridId' => $grid->getId(),
                                'coordinate' => array('x' => '50', 'y' => '50'),
                                'htmlString' => $this->renderView('_dashboard/node/_form.html.twig', array(
                                    'grid' => $grid,
                                    'worldmark' => $worldmark,
                                    'node' => $node,
                                    'form' => $form->createView(),
                                )),
                                'nodeId' => $node->getId(),
                            ),
                        ),
                    ),
                ));
            }

            return $this->json(array('error' => 'Not found'), 404);
        }

        throw $this->createNotFoundException();
    }

    #[Route('/delete-{id}', name: 'bo_node_delete', methods: ['POST'])]
    public function delete(Request $request, Grid $grid, Worldmark $worldmark, Node $node): JsonResponse {
        if($request->isXmlHttpRequest()) {
            if($this->isGranted('ROLE_CONTRIBUTOR')) {
                $form = $this->nodeRepository->getForm('bo_node_delete', $grid, $worldmark, $node);
                $form->handleRequest($request);

                if($form->isSubmitted()) {
                    if($form->isValid()) {
                        $nodeId = $node->getId();

                        if($this->isGranted('ROLE_ADMIN')) {
                            $screenshotGetMethods = array('getScreenshotA', 'getScreenshotB', 'getScreenshotC', 'getScreenshotD', 'getScreenshotE');

                            foreach($screenshotGetMethods as $method) {
                                if(is_callable(array($node, $method)) && $node->$method() !== null) {
                                    $this->fileManager->removeScreenshot($node->$method());
                                }
                            }

                            $this->_em->remove($node);
                        }

                        $this->_em->flush();

                        $deleteDate=new DateTime();

                        return $this->json(array(
                            '::function' => array(
                                array(
                                    'name'=>'paq_event',
                                    'params' => array(
                                        'type' => 'trackEvent',
                                        'name' => "Contribution: Nodes",
                                        'value' => "Nodes deleted by {$this->getUser()->getUserIdentifier()}",
                                    ),
                                ),
                                array(
                                    'name' => 'paq_event',
                                    'params' => array(
                                        'type' => 'trackEvent',
                                        'name' => "Contribution: {$node->getWorldmark()->getCategory()->getName()} nodes category",
                                        'value' => "Nodes deleted by {$this->getUser()->getUserIdentifier()}",
                                    ),
                                ),
                                array(
                                    'name' => 'paq_event',
                                    'params' => array(
                                        'type' => 'trackEvent',
                                        'name' => "Contribution: {$node->getGrid()->getRegion()->getName()} nodes log",
                                        'value' => "[{$deleteDate->format('Y-m-d H:i:s')}] Node {$node->getId()} was deleted by {$this->getUser()->getUserIdentifier()}",
                                    ),
                                ),
                                array(
                                    'name' => 'node_removeElement',
                                    'params' => array(
                                        'gridId' => $grid->getId(),
                                        'nodeId' => $nodeId,
                                    ),
                                ),
                                array(
                                    'name' => 'modal_unload',
                                    'params' => null,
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
                            'name' => 'modal_load',
                            'params' => array(
                                'htmlString' => $this->renderView('_dashboard/node/_delete_form.html.twig', array(
                                    'grid' => $grid,
                                    'worldmark' => $worldmark,
                                    'node' => $node,
                                    'form' => $form->createView(),
                                )),
                            ),
                        ),
                    ),
                ));
            }

            return $this->json(array('error' => 'Not found'), 404);
        }

        throw $this->createNotFoundException();
    }
}
