<?php

namespace App\EventListener;

use App\Extension\PhpExtension;
use App\Kernel;
use App\Repository\RegionRepository;
use App\Repository\WorldmarkCategoryRepository;
use Detection\MobileDetect;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Security;
use Twig\Environment as TwigEnvironment;

class KernelListener {
    public function __construct(private Security $security,
                                private RouterInterface $router,
                                private TwigEnvironment $twigEnvironment,
                                private PhpExtension $phpExtension,
                                // private MobileDetect $mobileDetect,
                                private RegionRepository $regionRepository,
                                private WorldmarkCategoryRepository $worldmarkCategoryRepository) {}

    public function onKernelRequest(RequestEvent $requestEvent) {
        $request=$requestEvent->getRequest();

        if(!$requestEvent->isMainRequest() || $request->isXmlHttpRequest()) {
            return;
        }

        if(($this->phpExtension->strStartWith($request->attributes->get('_route'), 'bo_')
                && !$this->security->isGranted('ROLE_CONTRIBUTOR'))
            || ($this->phpExtension->strStartWith($request->getRequestUri(), '/dev')
                && (!$this->security->getUser() || !$this->security->isGranted('ROLE_ADMIN')))) {

            throw new NotFoundHttpException("Page not found");
        }
    }


    public function onKernelController(ControllerEvent $controllerEvent) {
        if(!$controllerEvent->isMainRequest()) {
            return;
        }

        $request = $controllerEvent->getRequest();

        $route = $request->attributes->get('_route');

        $this->twigEnvironment->addGlobal('user', $this->security->getUser());
        $this->twigEnvironment->addGlobal('route', $route);
        $this->twigEnvironment->addGlobal('locale', $request->getLocale());
        $this->twigEnvironment->addGlobal('gameVersion', Kernel::GAME_VERSION);
        $this->twigEnvironment->addGlobal('supportedGameVersion', Kernel::SUPPORTED_GAME_VERSION);
        $this->twigEnvironment->addGlobal('isTouchDevice', $this->isTouchDevice());

        $regions = $this->regionRepository->getRegions();
        $this->twigEnvironment->addGlobal('regions', $regions);
    }

    public function onKernelResponse(ResponseEvent $responseEvent) {
    }

    public function onKernelException(ExceptionEvent $exceptionEvent) {
    }

    private function isTouchDevice(): array {
        $detect = new MobileDetect();

        return array(
            'isTablet' => $detect->isTablet(),
            'isMobile' => $detect->isMobile(),
        );
    }
}