<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PublicPortalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_pages_render_successfully(): void
    {
        $this->get('/')->assertOk();
        $this->get('/profil')->assertOk();
        $this->get('/berita')->assertOk();
        $this->get('/ppdb')->assertOk();
        $this->get('/galeri')->assertOk();
        $this->get('/unduhan')->assertOk();
        $this->get('/kontak')->assertOk();
    }

    public function test_visitor_can_submit_contact_feedback(): void
    {
        $response = $this->post('/kontak', [
            'name' => 'Wali Murid Uji',
            'email' => 'wali@example.com',
            'phone' => '08123456789',
            'subject' => 'Pertanyaan Jadwal Masuk',
            'type' => 'contact',
            'message' => 'Kapan jadwal masuk semester baru dimulai?',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('feedback_messages', [
            'email' => 'wali@example.com',
            'subject' => 'Pertanyaan Jadwal Masuk',
        ]);
    }
}
