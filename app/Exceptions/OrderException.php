<?php

namespace App\Exceptions;

use RuntimeException;

/** A business-rule failure in the ordering flow; the message is safe to show to the user. */
class OrderException extends RuntimeException
{
}
