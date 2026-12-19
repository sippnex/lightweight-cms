<?php

declare(strict_types=1);

/** A failed single sign-on step. The message is for the error log, never for the visitor. */
final class OidcException extends RuntimeException
{
}
