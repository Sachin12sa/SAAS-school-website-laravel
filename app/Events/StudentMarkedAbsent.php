<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StudentMarkedAbsent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly User   $student,
        public readonly string $attendanceDate,
        public readonly ?string $remarks = null,
    ) {}
}
