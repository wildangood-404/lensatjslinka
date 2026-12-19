<?php

namespace App\Services\Pumk;

use InvalidArgumentException;

class PumkBriSnapshotParseException extends InvalidArgumentException
{
    /**
     * @param list<array{row:int,identity:string,status:string,column:?string,message:string}> $errors
     */
    public function __construct(public readonly array $errors, string $message)
    {
        parent::__construct($message);
    }
}
