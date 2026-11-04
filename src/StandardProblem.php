<?php

declare(strict_types=1);

namespace Staegi\ApiFoundation;

use Staegi\ApiFoundation\Contracts\ProblemType;
use Symfony\Component\HttpFoundation\Response;

/** Problems every API reports, rendered by ProblemRenderers. */
enum StandardProblem: string implements ProblemType
{
    case ValidationError = 'validation-error';
    case Unauthenticated = 'unauthenticated';
    case Forbidden = 'forbidden';
    case NotFound = 'not-found';
    case TooManyRequests = 'too-many-requests';

    public function slug(): string
    {
        return $this->value;
    }

    public function title(): string
    {
        return match ($this) {
            self::ValidationError => 'Validation Error',
            self::Unauthenticated => 'Unauthenticated',
            self::Forbidden => 'Forbidden',
            self::NotFound => 'Not Found',
            self::TooManyRequests => 'Too Many Requests',
        };
    }

    public function status(): int
    {
        return match ($this) {
            self::ValidationError => Response::HTTP_UNPROCESSABLE_ENTITY,
            self::Unauthenticated => Response::HTTP_UNAUTHORIZED,
            self::Forbidden => Response::HTTP_FORBIDDEN,
            self::NotFound => Response::HTTP_NOT_FOUND,
            self::TooManyRequests => Response::HTTP_TOO_MANY_REQUESTS,
        };
    }
}
