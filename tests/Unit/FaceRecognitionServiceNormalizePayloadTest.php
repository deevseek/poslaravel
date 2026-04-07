<?php

namespace Tests\Unit;

use App\Services\FaceRecognitionService;
use ReflectionClass;
use Tests\TestCase;

class FaceRecognitionServiceNormalizePayloadTest extends TestCase
{
    public function test_normalize_payload_marks_non_live_face_as_liveness_failed(): void
    {
        $service = app(FaceRecognitionService::class);
        $reflection = new ReflectionClass($service);
        $method = $reflection->getMethod('normalizePayload');
        $method->setAccessible(true);

        $normalized = $method->invoke($service, [
            'matched' => true,
            'user_id' => 10,
            'is_live' => false,
            'faces_detected' => 1,
        ], 'identify');

        $this->assertSame('liveness_failed', $normalized['error']);
    }

    public function test_normalize_payload_converts_spoof_related_error_text_to_liveness_failed(): void
    {
        $service = app(FaceRecognitionService::class);
        $reflection = new ReflectionClass($service);
        $method = $reflection->getMethod('normalizePayload');
        $method->setAccessible(true);

        $normalized = $method->invoke($service, [
            'error' => 'Spoof attack detected from screen replay',
            'matched' => false,
            'faces_detected' => 1,
        ], 'identify');

        $this->assertSame('liveness_failed', $normalized['error']);
    }
}
