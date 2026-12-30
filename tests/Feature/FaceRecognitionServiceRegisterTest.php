<?php

namespace Tests\Feature;

use App\Services\FaceRecognitionService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FaceRecognitionServiceRegisterTest extends TestCase
{
    public function test_register_face_sends_tenant_id_to_python_api(): void
    {
        Http::fake([
            '*' => Http::response([
                'registered' => true,
                'faces_detected' => 1,
            ], 200),
        ]);

        $service = new FaceRecognitionService();
        $result = $service->registerFace('data:image/jpeg;base64,AAAA', 11, 7);

        $this->assertTrue($result['registered']);
        $this->assertSame(1, $result['faces_detected']);

        Http::assertSent(function ($request): bool {
            return $request['tenant_id'] === '7'
                && $request['employee_id'] === '11'
                && $request['user_id'] === '11'
                && isset($request['image']);
        });
    }
}