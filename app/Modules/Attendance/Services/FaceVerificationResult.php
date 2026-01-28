<?php

namespace App\Modules\Attendance\Services;

class FaceVerificationResult
{
    public function __construct(
        public readonly bool $matched,
        public readonly float $confidence,
        public readonly ?string $error = null,
        public readonly ?string $detail = null,
        public readonly ?int $facesDetected = null,
    ) {
    }
}
