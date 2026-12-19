<?php

namespace App\Services\Pumk;

use RuntimeException;
use Throwable;

class PumkBriSnapshotWriteException extends RuntimeException
{
    public function __construct(
        public readonly int $sourceRow,
        public readonly string $identity,
        public readonly ?string $column,
        Throwable $previous,
    ) {
        parent::__construct('Snapshot tidak dapat menyimpan satu baris data.', 0, $previous);
    }
}
