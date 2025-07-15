<?php

namespace App\Doctrine\DBAL\Types;

use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

class TinyintType extends Type {
    private const TINYINT='tinyint';

    /**
     * @return string
     */
    public function getName(): string {
        return self::TINYINT;
    }

    /**
     * @param array $column
     * @param AbstractPlatform $platform
     * @return string
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string {
        $declaration="TINYINT(1)";

        if(array_key_exists('unsigned', $column) && $column['unsigned'] === true) {
            $declaration.=" UNSIGNED";
        }

        $declaration.=" COMMENT '(DC2Type:tinyint)'";

        return $declaration;
    }

    /**
     * @return bool
     */
    public function canRequireSQLConversion(): bool {
        return false;
    }

    /**
     * @param $value
     * @param AbstractPlatform $platform
     * @return int|null
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): ?int {
        return $value === null ? null : (int)$value;
    }

    /**
     * @param $value
     * @param AbstractPlatform $platform
     * @return int|null
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?int {
        return $value === null ? null : (int)$value;
    }

    /**
     * @return int
     */
    public function getBindingType(): int {
        return ParameterType::INTEGER;
    }
}