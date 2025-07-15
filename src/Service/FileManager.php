<?php

namespace App\Service;

use App\Entity\Item;
use App\Entity\Monster;
use Exception;
use Imagick;
use ImagickPixel;
use Ramsey\Uuid\Uuid;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class FileManager {
    private Filesystem $filesystem;
    private array $parameters;

    public function __construct(ParameterBagInterface $parameterBag) {
        $this->filesystem=new Filesystem();
        $this->parameters=array(
            'assets'=>$parameterBag->get('assets'),
            'env'=>$parameterBag->get('kernel.environment')
        );
    }

    private function generateUuid(?string $directory): bool|string {
        if($directory) {
            $scan=scandir($directory);
            if($scan) {
                do {
                    $filename=Uuid::uuid1()->toString();
                } while(in_array($filename, $scan));

                return $filename;
            } else {
                return false;
            }
        } else {
            return Uuid::uuid1()->toString();
        }
    }

    private function resizeJpeg(string $sourceFile, string $targetPath, string $filename, int $width, int $height, int $quality = 100): array {
        try {
            $img = new Imagick();
            $img->setResolution(72, 72);
            $img->setBackgroundColor((new ImagickPixel('#1B283B')));
            $img->setInterlaceScheme(Imagick::INTERLACE_LINE);

            $img->readImage($sourceFile);
            $img->setImageUnits(Imagick::RESOLUTION_PIXELSPERINCH);
            $img->setImageResolution(72, 72);

            $img->setImageFormat('jpeg');
            $img->setImageCompression(Imagick::COMPRESSION_JPEG);
            $img->setImageCompressionQuality($quality);

            if($img->getImageWidth() > $width) {
                $img->scaleImage($width, $height, true);
            }

            $img->extentImage($width, $height, (($img->getImageWidth() - $width) / 2), (($img->getImageHeight() - $height) / 2));

            $img->stripImage();
            $img->writeImage("$targetPath/$filename.jpeg");
            $img->clear();
            $img->destroy();

            return array(
                'error'=>false,
                'message'=>null,
            );
        } catch(Exception) {
            return array(
                'error'=>true,
                'message'=>'Could not write file to disk',
            );
        }
    }

    private function resizePng(string $sourceFile, string $targetPath, string $filename, int $width, int $height): array {
        try {
            $img=new Imagick();
            $img->setResolution(72, 72);
            $img->setBackgroundColor((new ImagickPixel('transparent')));

            $img->readImage($sourceFile);
            $img->setImageUnits(Imagick::RESOLUTION_PIXELSPERINCH);
            $img->setImageResolution(72, 72);
            $img->setImageFormat('png');

            $img->scaleImage($width, $height, true);
            $img->extentImage($width, $height, (($img->getImageWidth() - $width) / 2), (($img->getImageHeight() - $height) / 2));

            $img->stripImage();
            $img->writeImage("$targetPath/$filename.png");
            $img->clear();
            $img->destroy();

            return array(
                'error'=>false,
                'message'=>null,
            );
        } catch(Exception) {
            return array(
                'error'=>true,
                'message'=>'Could not write file to disk',
            );
        }
    }

    private function uploadFile(UploadedFile $uploadedFile, string $type): array {
        if(!in_array($type, array('map', 'screenshot', 'item', 'monster', 'worldmark'))) {
            return array(
                'error'=>true,
                'filename'=>null,
                'message'=>'File could not be processed',
            );
        }

        $ext=$uploadedFile->guessExtension();

        if(!$ext) {
            return array(
                'error'=>true,
                'filename'=>null,
                'message'=>'Cannot guess file extension from mimetype',
            );
        }

        if(!in_array($ext, $this->parameters['assets'][$type]['ext'])) {
            return array(
                'error'=>true,
                'filename'=>null,
                'message'=>sprintf("File type not supported. Supported files types are [%s]", implode(', ', $this->parameters['assets'][$type]['ext'])),
            );
        }

        $this->filesystem->mkdir($this->parameters['assets'][$type]['upload_path'], 0775);
        $filename=$this->generateUuid($this->parameters['assets'][$type]['upload_path']);

        $uploadedFile->move($this->parameters['assets'][$type]['upload_path'], "$filename.$ext");

        if(in_array($type, array('item', 'monster', 'worldmark'))) {
            $imgWidth = match ($type) {
                'item', 'monster' => $imgHeight = 160,
                'worldmark' => $imgHeight = 48,
                default => $imgHeight = null,
            };

            if($imgWidth === null) {
                return array(
                    'error'=>true,
                    'filename'=>null,
                    'message'=>'Could not define image dimensions',
                );
            }

            $process=$this->resizePng("{$this->parameters['assets'][$type]['upload_path']}/$filename.$ext",
                                      $this->parameters['assets'][$type]['upload_path'], $filename, $imgWidth, $imgHeight);

            if($process['error']) {
                if($type == 'item') {
                    $this->removeItemIcon("$filename.$ext");
                } elseif($type == 'monster') {
                    $this->removeMonsterIcon("$filename.$ext");
                } elseif($type == 'worldmark') {
                    $this->removeWorldmarkIcon("$filename.$ext");
                }


                return array(
                    'error'=>true,
                    'filename'=>null,
                    'message'=>'Could not write item file to disk',
                );
            }
        } else if($type == 'screenshot') {
            $imgSizes=getimagesize("{$this->parameters['assets'][$type]['upload_path']}/$filename.$ext");

            if($imgSizes[0] < 1280 || $imgSizes[1] < 720) {
                $this->filesystem->remove("{$this->parameters['assets'][$type]['upload_path']}/$filename.$ext");

                return array(
                    'error'=>true,
                    'filename'=>null,
                    'message'=>'Screenshot must be at least 1280*720 pixels',
                );
            }

            $process=$this->resizeJpeg("{$this->parameters['assets'][$type]['upload_path']}/$filename.$ext",
                                      $this->parameters['assets'][$type]['upload_path'], $filename,
                                       1280, 720);

            if($process['error']) {
                $this->removeScreenshot("$filename.$ext");

                return array(
                    'error'=>true,
                    'filename'=>null,
                    'message'=>'Could not write screenshot file to disk',
                );
            }

            if(in_array($ext, ['jpg', 'png'])) {
                $this->filesystem->remove("{$this->parameters['assets'][$type]['upload_path']}/$filename.$ext");
                $ext = 'jpeg';
            }

            $process=$this->resizeJpeg("{$this->parameters['assets'][$type]['upload_path']}/$filename.$ext",
                                      $this->parameters['assets'][$type]['thumbnail_path'], $filename, 320, 180, 65);

            if($process['error']) {
                $this->removeScreenshot("$filename.$ext");

                return array(
                    'error'=>true,
                    'filename'=>null,
                    'message'=>'Could not write screenshot file to disk',
                );
            }

            if($this->parameters['env'] == 'dev') {
                $this->filesystem->copy("{$this->parameters['assets'][$type]['thumbnail_path']}/$filename.$ext",
                                        str_replace("dev.genshin-world.com",
                                                    "genshin-world.com",
                                                    "{$this->parameters['assets'][$type]['thumbnail_path']}/$filename.$ext"));
            } elseif($this->parameters['env'] == 'prod') {
                $this->filesystem->copy("{$this->parameters['assets'][$type]['thumbnail_path']}/$filename.$ext",
                                        str_replace("genshin-world.com",
                                                    "dev.genshin-world.com",
                                                    "{$this->parameters['assets'][$type]['thumbnail_path']}/$filename.$ext"));
            }
        }

        if($this->parameters['env'] == 'dev') {
            $this->filesystem->copy("{$this->parameters['assets'][$type]['upload_path']}/$filename.$ext",
                                    str_replace("dev.genshin-world.com",
                                                "genshin-world.com",
                                                "{$this->parameters['assets'][$type]['upload_path']}/$filename.$ext"));
        } elseif($this->parameters['env'] == 'prod') {
            $this->filesystem->copy("{$this->parameters['assets'][$type]['upload_path']}/$filename.$ext",
                                    str_replace("genshin-world.com",
                                                "dev.genshin-world.com",
                                                "{$this->parameters['assets'][$type]['upload_path']}/$filename.$ext"));
        }

        return array(
            'error'=>false,
            'filename'=>"$filename.$ext",
            'message'=>null,
        );
    }

    private function removeLocalFile(string $filePath) {
        $this->filesystem->remove($filePath);
    }

    public function uploadMapFile(UploadedFile $uploadedFile): array {
        return $this->uploadFile($uploadedFile, 'map');
    }

    public function removeMapFile(string $filename) {
        $this->removeLocalFile("{$this->parameters['assets']['map']['upload_path']}/$filename");

        if($this->parameters['env'] == 'dev') {
            $this->removeLocalFile(str_replace("dev.genshin-world.com",
                                               "genshin-world.com",
                                               "{$this->parameters['assets']['map']['upload_path']}/$filename"));
        } elseif($this->parameters['env'] == 'prod') {
            $this->removeLocalFile(str_replace("genshin-world.com",
                                               "dev.genshin-world.com",
                                               "{$this->parameters['assets']['map']['upload_path']}/$filename"));
        }
    }

    public function uploadItemIcon(UploadedFile $uploadedFile): array {
        return $this->uploadFile($uploadedFile, 'item');
    }

    public function removeItemIcon(string $filename) {
        $this->removeLocalFile("{$this->parameters['assets']['item']['upload_path']}/$filename");

        if($this->parameters['env'] == 'dev') {
            $this->removeLocalFile(str_replace("dev.genshin-world.com",
                                               "genshin-world.com",
                                               "{$this->parameters['assets']['item']['upload_path']}/$filename"));
        } elseif($this->parameters['env'] == 'prod') {
            $this->removeLocalFile(str_replace("genshin-world.com",
                                               "dev.genshin-world.com",
                                               "{$this->parameters['assets']['item']['upload_path']}/$filename"));
        }
    }

    public function uploadMonsterIcon(UploadedFile $uploadedFile): array {
        return $this->uploadFile($uploadedFile, 'monster');
    }

    public function removeMonsterIcon(string $filename) {
        $this->removeLocalFile("{$this->parameters['assets']['monster']['upload_path']}/$filename");

        if($this->parameters['env'] == 'dev') {
            $this->removeLocalFile(str_replace("dev.genshin-world.com",
                                               "genshin-world.com",
                                               "{$this->parameters['assets']['monster']['upload_path']}/$filename"));
        } elseif($this->parameters['env'] == 'prod') {
            $this->removeLocalFile(str_replace("genshin-world.com",
                                               "dev.genshin-world.com",
                                               "{$this->parameters['assets']['monster']['upload_path']}/$filename"));
        }
    }

    public function uploadWorldmarkIcon(UploadedFile $uploadedFile): array {
        return $this->uploadFile($uploadedFile, 'worldmark');
    }

    public function getWorldmarkIconFromEntity(Item|Monster $entity): array {
        $type = $entity instanceof Item ? 'item' : 'monster';

        if(!$this->filesystem->exists("{$this->parameters['assets'][$type]['upload_path']}/{$entity->getIcon()}")) {
            return array(
                'error'=>true,
                'filename'=>null,
                'message'=>'Could not find any file to copy',
            );
        }

        $itemFile=new File("{$this->parameters['assets'][$type]['upload_path']}/{$entity->getIcon()}");
        $ext=$itemFile->guessExtension();

        $filename=$this->generateUuid($this->parameters['assets']['worldmark']['upload_path']);

        $this->filesystem->mkdir($this->parameters['assets']['worldmark']['upload_path'], 0775);
        $this->filesystem->copy("{$this->parameters['assets'][$type]['upload_path']}/{$entity->getIcon()}",
                                "{$this->parameters['assets']['worldmark']['upload_path']}/$filename.$ext");

        $process=$this->resizePng("{$this->parameters['assets']['worldmark']['upload_path']}/$filename.$ext",
                                   $this->parameters['assets']['worldmark']['upload_path'], $filename, 48, 48);

        if($this->parameters['env'] == 'dev') {
            $this->filesystem->copy("{$this->parameters['assets']['worldmark']['upload_path']}/$filename.$ext",
                                    str_replace("dev.genshin-world.com",
                                                "genshin-world.com",
                                                "{$this->parameters['assets']['worldmark']['upload_path']}/$filename.$ext"));
        } elseif($this->parameters['env'] == 'prod') {
            $this->filesystem->copy("{$this->parameters['assets']['worldmark']['upload_path']}/$filename.$ext",
                                    str_replace("genshin-world.com",
                                                "dev.genshin-world.com",
                                                "{$this->parameters['assets']['worldmark']['upload_path']}/$filename.$ext"));
        }

        if($process['error']) {
            $this->removeItemIcon($filename);

            return array(
                'error'=>true,
                'filename'=>null,
                'message'=>'Could not write item icon file to disk',
            );
        }

        return array(
            'error'=>false,
            'filename'=>"$filename.$ext",
            'message'=>null,
        );
    }

    public function removeWorldmarkIcon(string $filename) {
        $this->removeLocalFile("{$this->parameters['assets']['worldmark']['upload_path']}/$filename");
    }

    public function uploadScreenshot(UploadedFile $uploadedFile): array {
        return $this->uploadFile($uploadedFile, 'screenshot');
    }

    public function removeScreenshot(string $filename) {
        $this->removeLocalFile("{$this->parameters['assets']['screenshot']['upload_path']}/$filename");
        $this->removeLocalFile("{$this->parameters['assets']['screenshot']['thumbnail_path']}/$filename");

        if($this->parameters['env'] == 'dev') {
            $this->removeLocalFile(str_replace("dev.genshin-world.com",
                                               "genshin-world.com",
                                               "{$this->parameters['assets']['screenshot']['upload_path']}/$filename"));

            $this->removeLocalFile(str_replace("dev.genshin-world.com",
                                               "genshin-world.com",
                                               "{$this->parameters['assets']['screenshot']['thumbnail_path']}/$filename"));
        } elseif($this->parameters['env'] == 'prod') {
            $this->removeLocalFile(str_replace("genshin-world.com",
                                               "dev.genshin-world.com",
                                               "{$this->parameters['assets']['screenshot']['upload_path']}/$filename"));

            $this->removeLocalFile(str_replace("genshin-world.com",
                                               "dev.genshin-world.com",
                                               "{$this->parameters['assets']['screenshot']['thumbnail_path']}/$filename"));
        }
    }
}