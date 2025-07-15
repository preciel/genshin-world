<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel {
    use MicroKernelTrait;

    public const GAME_VERSION = 3.6;
    public const SUPPORTED_GAME_VERSION=array(
        1.0, 1.1, 1.2, 1.3, 1.4, 1.5, 1.6,
        2.0, 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 2.7, 2.8,
        3.0, 3.1, 3.2, 3.3, 3.4, 3.5, 3.6
    );
}
