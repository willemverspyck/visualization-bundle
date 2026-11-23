<?php

declare(strict_types=1);

namespace Spyck\VisualizationBundle\Utility;

use DateTimeInterface;
use Exception;
use Spyck\VisualizationBundle\Callback\Callback;

final class FieldUtility
{
    public const FIELD_VALUE = 'value';
    public const FIELD_ADDITION = 'addend';
    public const FIELD_DIVISION = 'divisor';
    public const FIELD_MULTIPLICATION = 'multiplier';
    public const FIELD_SUBTRACTION = 'subtrahend';

    /**
     * @throws Exception
     */
    public static function getAddition(array $data, array $parameters): ?float
    {
        ArrayUtility::hasKeysInArrayWithException([self::FIELD_VALUE, self::FIELD_ADDITION], $parameters);

        $dataValue = self::getValue($parameters[self::FIELD_VALUE], $data);
        $dataAddend = self::getValue($parameters[self::FIELD_ADDITION], $data);

        if (null !== $dataValue && null !== $dataAddend) {
            return $dataValue + $dataAddend;
        }

        return null;
    }

    /**
     * @throws Exception
     */
    public static function getDivision(array $data, array $parameters): ?float
    {
        ArrayUtility::hasKeysInArrayWithException([self::FIELD_VALUE, self::FIELD_DIVISION], $parameters);

        $dataValue = self::getValue($parameters[self::FIELD_VALUE], $data);
        $dataDivisor = self::getValue($parameters[self::FIELD_DIVISION], $data);

        if (null !== $dataValue && null !== $dataDivisor && $dataDivisor > 0) {
            return $dataValue / $dataDivisor;
        }

        return null;
    }

    /**
     * @throws Exception
     */
    public static function getMultiplication(array $data, array $parameters): ?float
    {
        ArrayUtility::hasKeysInArrayWithException([self::FIELD_VALUE, self::FIELD_MULTIPLICATION], $parameters);

        $dataValue = self::getValue($parameters[self::FIELD_VALUE], $data);
        $dataMultiplier = self::getValue($parameters[self::FIELD_MULTIPLICATION], $data);

        if (null !== $dataValue && null !== $dataMultiplier) {
            return $dataValue * $dataMultiplier;
        }

        return null;
    }

    /**
     * @throws Exception
     */
    public static function getSubtraction(array $data, array $parameters): ?float
    {
        ArrayUtility::hasKeysInArrayWithException([self::FIELD_VALUE, self::FIELD_SUBTRACTION], $parameters);

        $dataValue = self::getValue($parameters[self::FIELD_VALUE], $data);
        $dataSubtrahend = self::getValue($parameters[self::FIELD_SUBTRACTION], $data);

        if (null !== $dataValue && null !== $dataSubtrahend) {
            return $dataValue - $dataSubtrahend;
        }

        return null;
    }

    /**
     * @throws Exception
     */
    public static function getDecreaseRate(array $data, array $parameters): ?float
    {
        ArrayUtility::hasKeysInArrayWithException([self::FIELD_VALUE, 'decrease'], $parameters);

        $dataValue = self::getValue($parameters[self::FIELD_VALUE], $data);
        $dataDecrease = self::getValue($parameters['decrease'], $data);

        if (null !== $dataValue && $dataValue > 0 && null !== $dataDecrease) {
            return ($dataValue - $dataDecrease) / $dataValue;
        }

        return null;
    }

    /**
     * @throws Exception
     */
    public static function getIncreaseRate(array $data, array $parameters): ?float
    {
        ArrayUtility::hasKeysInArrayWithException([self::FIELD_VALUE, 'increase'], $parameters);

        $dataValue = self::getValue($parameters[self::FIELD_VALUE], $data);
        $dataIncrease = self::getValue($parameters['increase'], $data);

        if (null !== $dataValue && null !== $dataIncrease && $dataIncrease > 0) {
            return ($dataValue - $dataIncrease) / $dataIncrease;
        }

        return null;
    }

    public static function getValue(bool|Callback|DateTimeInterface|float|int|string|null $value, array $data): bool|DateTimeInterface|float|int|string|null
    {
        if ($value instanceof Callback) {
            return call_user_func($value->getName(), $data, $value->getParameters());
        }

        if (null === $value) {
            return null;
        }

        return array_key_exists($value, $data) ? $data[$value] : null;
    }
}
