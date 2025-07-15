<?php

namespace App\Extension;

use Ramsey\Uuid\Uuid;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class TwigExtension extends AbstractExtension {
    public function getFunctions(): array {
        return array(
            new TwigFunction('getUuid', array($this, 'getUuidFunction')),
        );
    }

    public function getFilters(): array {
        return array(
            new TwigFilter('json_decode', array($this, 'jsonDecodeFilter')),
            new TwigFilter('start_with', array($this, 'strStartWithFilter')),
            new TwigFilter('end_with', array($this, 'strEndWithFilter')),
            new TwigFilter('like', array($this, 'strLikeFilter')),
            new TwigFilter('pad', array($this, 'strPadFilter')),
            new TwigFilter('trim', array($this, 'trimFilter')),
            new TwigFilter('shuffle_array', array($this, 'shuffleArrayFilter')),
        );
    }

    //<editor-fold desc="TWIG FUNCTIONS">
    public function getUuidFunction(): string {
        return Uuid::uuid1()->toString();
    }
    //</editor-fold>

    //<editor-fold desc="TWIG FILTERS">
    public function jsonDecodeFilter($json): mixed {
        if($this->isJson($json)) {
            return json_decode($json);
        }

        return false;
    }

    public function strStartWithFilter(string $str, string $needle): bool {
        if($str === '' || $needle === '' || strlen($needle) > strlen($str) || substr_compare($str, $needle, 0, strlen($needle)) !== 0) {
            return false;
        } else {
            return true;
        }
    }

    public function strEndWithFilter(string $str, string $needle): bool {
        if($str === '' || $needle === '' || strlen($needle) > strlen($str) || substr_compare($str, $needle, strlen($str) - strlen($needle), strlen($needle)) !== 0) {
            return false;
        } else {
            return true;
        }
    }

    public function strLikeFilter(string $str, string $needle, bool $ignoreCase = false): bool {
        if($ignoreCase) {
            return str_contains(strtolower($str), strtolower($needle));
        } else {
            return str_contains($str, $needle);
        }
    }

    public function strPadFilter(string $str, int $padLength, string $padString, string $direction = 'left'): string {
        $strPad = null;
        if($direction == 'left') {
            $strPad = STR_PAD_LEFT;
        } elseif($direction == 'right') {
            $strPad = STR_PAD_RIGHT;
        } elseif($direction == 'both') {
            $strPad = STR_PAD_BOTH;
        }
        if($strPad !== null) {
            return str_pad($str, $padLength, $padString, $strPad);
        } else {
            return $str;
        }
    }

    public function trimFilter($input): array|string {
        return !is_array($input) ? trim($input) : array_map(array($this, 'trim',), $input);
    }

    /**
     * @param array $array
     * @return array
     */
    public function shuffleArrayFilter(array $array): array {
        shuffle($array);

        return $array;
    }

    //</editor-fold>

    private function isJson($string): bool {
        json_decode($string);

        return (json_last_error() == JSON_ERROR_NONE);
    }
}