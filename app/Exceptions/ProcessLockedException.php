<?php

namespace App\Exceptions;

use App\Models\Process;
use RuntimeException;

/** Thao tác trên dữ liệu của quá trình đã đóng (chỉ được xem). */
class ProcessLockedException extends RuntimeException
{
    public function __construct(public readonly Process $process)
    {
        parent::__construct(__('process.locked', ['code' => $process->code]));
    }
}
