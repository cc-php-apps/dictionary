<?php

declare(strict_types=1);

namespace CloudCastle\Dictionary\Exception;

use Throwable;

/**
 * Маркер всех исключений пакета: позволяет перехватывать их одним catch.
 */
interface DictionaryExceptionInterface extends Throwable
{
}
