<?php

namespace MuratCanKuru\LaravelWhatsappPackage\Tests\Feature;

use MuratCanKuru\LaravelWhatsappPackage\Models\WhatsappSession;
use MuratCanKuru\LaravelWhatsappPackage\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class WhatsappSessionTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_create_whatsapp_session()
    {
        $user = $this->createUser();

        $session = WhatsappSession::create([
            'user_id' => $user->id,
            'session_id' => 'test-session-123',
            'status' => 'pending'
        ]);

        $this->assertDatabaseHas('whatsapp_sessions', [
            'user_id' => $user->id,
            'session_id' => 'test-session-123',
            'status' => 'pending'
        ]);

        $this->assertTrue($session->isPending());
        $this->assertFalse($session->isReady());
    }

    /** @test */
    public function it_can_update_session_status()
    {
        $user = $this->createUser();
        
        $session = WhatsappSession::create([
            'user_id' => $user->id,
            'session_id' => 'test-session-123',
            'status' => 'pending'
        ]);

        $session->updateStatus('ready', ['phone' => '1234567890']);

        $this->assertEquals('ready', $session->fresh()->status);
        $this->assertTrue($session->fresh()->isReady());
    }

    /** @test */
    public function it_can_set_qr_code()
    {
        $user = $this->createUser();
        
        $session = WhatsappSession::create([
            'user_id' => $user->id,
            'session_id' => 'test-session-123',
            'status' => 'pending'
        ]);

        $qrCode = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAA...';
        $session->setQrCode($qrCode);

        $this->assertEquals($qrCode, $session->fresh()->qr_code);
        $this->assertEquals('pending', $session->fresh()->status);
    }

    /** @test */
    public function it_can_set_ready_status()
    {
        $user = $this->createUser();
        
        $session = WhatsappSession::create([
            'user_id' => $user->id,
            'session_id' => 'test-session-123',
            'status' => 'pending'
        ]);

        $clientInfo = [
            'phone' => '1234567890',
            'name' => 'Test User'
        ];

        $session->setReady($clientInfo);

        $fresh = $session->fresh();
        $this->assertEquals('ready', $fresh->status);
        $this->assertEquals('1234567890', $fresh->phone_number);
        $this->assertEquals('Test User', $fresh->name);
        $this->assertNull($fresh->qr_code);
    }

    /** @test */
    public function it_has_user_relationship()
    {
        $user = $this->createUser();
        
        $session = WhatsappSession::create([
            'user_id' => $user->id,
            'session_id' => 'test-session-123',
            'status' => 'pending'
        ]);

        $this->assertEquals($user->id, $session->user->id);
        $this->assertEquals($user->name, $session->user->name);
    }

    /** @test */
    public function it_can_filter_by_user()
    {
        $user1 = $this->createUser(['name' => 'User 1']);
        $user2 = $this->createUser(['name' => 'User 2']);

        WhatsappSession::create([
            'user_id' => $user1->id,
            'session_id' => 'session-1',
            'status' => 'ready'
        ]);

        WhatsappSession::create([
            'user_id' => $user2->id,
            'session_id' => 'session-2',
            'status' => 'ready'
        ]);

        $user1Sessions = WhatsappSession::forUser($user1->id)->get();
        $user2Sessions = WhatsappSession::forUser($user2->id)->get();

        $this->assertCount(1, $user1Sessions);
        $this->assertCount(1, $user2Sessions);
        $this->assertEquals('session-1', $user1Sessions->first()->session_id);
        $this->assertEquals('session-2', $user2Sessions->first()->session_id);
    }

    private function createUser(array $attributes = [])
    {
        $userModel = config('auth.providers.users.model', \App\Models\User::class);
        
        return $userModel::create(array_merge([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ], $attributes));
    }
}
