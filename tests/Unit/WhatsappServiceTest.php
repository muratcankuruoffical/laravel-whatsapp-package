<?php

namespace MuratCanKuru\LaravelWhatsappPackage\Tests\Unit;

use MuratCanKuru\LaravelWhatsappPackage\Services\WhatsappService;
use MuratCanKuru\LaravelWhatsappPackage\Tests\TestCase;
use Illuminate\Support\Facades\Http;

class WhatsappServiceTest extends TestCase
{
    protected WhatsappService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new WhatsappService();
    }

    /** @test */
    public function it_can_initialize_session()
    {
        Http::fake([
            '*/api/sessions/initialize' => Http::response([
                'success' => true,
                'session_id' => 'test-session'
            ], 200)
        ]);

        $result = $this->service->initializeSession('test-session');

        $this->assertTrue($result['success']);
        $this->assertEquals('test-session', $result['data']['session_id']);
    }

    /** @test */
    public function it_can_send_message()
    {
        Http::fake([
            '*/api/messages/send' => Http::response([
                'success' => true,
                'message_id' => 'msg-123'
            ], 200)
        ]);

        $result = $this->service->sendMessage('test-session', '1234567890@c.us', 'Hello World');

        $this->assertTrue($result['success']);
        $this->assertEquals('msg-123', $result['message_id']);
    }

    /** @test */
    public function it_handles_service_errors()
    {
        Http::fake([
            '*/api/sessions/initialize' => Http::response([], 500)
        ]);

        $result = $this->service->initializeSession('test-session');

        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('error', $result);
    }

    /** @test */
    public function it_can_check_service_health()
    {
        Http::fake([
            '*/health' => Http::response(['status' => 'ok'], 200)
        ]);

        $result = $this->service->checkServiceHealth();

        $this->assertTrue($result['success']);
        $this->assertEquals('online', $result['status']);
    }
}
