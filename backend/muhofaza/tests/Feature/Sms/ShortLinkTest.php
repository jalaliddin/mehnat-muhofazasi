<?php

namespace Tests\Feature\Sms;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class ShortLinkTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_signed_redirects_to_download(): void
    {
        $certificate = $this->makeCertificate($this->makeResult($this->makeExam()), [
            'short_code'  => 'Ab3dE9K2',
            'signed_path' => 'certificates/signed/x.png',
        ]);

        $response = $this->get('/s/Ab3dE9K2')->assertStatus(302);

        $this->assertStringEndsWith("/api/public/certificates/{$certificate->public_code}/download", $response->headers->get('Location'));
    }

    public function test_unsigned_redirects_to_verify_page(): void
    {
        $certificate = $this->makeCertificate($this->makeResult($this->makeExam()), ['short_code' => 'Ab3dE9K2']);

        $response = $this->get('/s/Ab3dE9K2')->assertStatus(302);

        $this->assertStringEndsWith("/sertifikat/{$certificate->public_code}", $response->headers->get('Location'));
    }

    public function test_unknown_code_404(): void
    {
        $this->get('/s/NoSuch12')->assertNotFound()->assertSee('Sertifikat topilmadi');
    }

    public function test_deleted_certificate_link_404(): void
    {
        $certificate = $this->makeCertificate($this->makeResult($this->makeExam()), [
            'short_code'  => 'Ab3dE9K2',
            'signed_path' => 'certificates/signed/x.png',
        ]);
        $certificate->delete();

        $this->get('/s/Ab3dE9K2')->assertNotFound();
    }

    public function test_no_session_cookie(): void
    {
        $this->makeCertificate($this->makeResult($this->makeExam()), [
            'short_code'  => 'Ab3dE9K2',
            'signed_path' => 'certificates/signed/x.png',
        ]);

        $response = $this->get('/s/Ab3dE9K2');

        $this->assertNull($response->headers->get('Set-Cookie'));
        $this->assertEmpty($response->headers->getCookies());
    }
}
