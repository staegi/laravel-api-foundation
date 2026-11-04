<?php

declare(strict_types=1);

namespace Staegi\ApiFoundation\Contracts;

/**
 * A kind of error the API reports (RFC 9457 "type"). Implement it with a backed
 * enum per application; StandardProblem covers the cases every API has.
 */
interface ProblemType
{
    /** Last part of the type URI, e.g. "not-found". */
    public function slug(): string;

    public function title(): string;

    public function status(): int;
}
