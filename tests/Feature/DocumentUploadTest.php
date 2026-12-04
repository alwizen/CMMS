<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Support\Documents\DocumentStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class DocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('r2');
        Storage::disk('r2')->buildTemporaryUploadUrlsUsing(
            fn (string $path): array => [
                'url' => 'https://r2.test/'.$path,
                'headers' => ['Host' => 'r2.test'],
            ],
        );
        Storage::disk('r2')->buildTemporaryUrlsUsing(
            fn (string $path): string => 'https://r2.test/get/'.$path,
        );
    }

    protected function makeUser(): User
    {
        return User::factory()->create(['status' => true]);
    }

    public function test_user_without_permission_cannot_request_upload_url(): void
    {
        $this->actingAs($this->makeUser())
            ->postJson('/admin/documents/upload-url', [
                'filename' => 'manual.pdf',
                'size' => 1024,
            ])
            ->assertForbidden();
    }

    public function test_upload_url_is_issued_for_allowed_file(): void
    {
        Gate::before(fn (): bool => true);

        $response = $this->actingAs($this->makeUser())
            ->postJson('/admin/documents/upload-url', [
                'filename' => 'Manual Operasi.pdf',
                'size' => 5 * 1024 * 1024,
            ])
            ->assertOk()
            ->assertJsonStructure(['url', 'headers', 'key', 'expires_at']);

        $this->assertStringStartsWith('documents/', $response->json('key'));
        $this->assertStringEndsWith('.pdf', $response->json('key'));
        $this->assertSame('https://r2.test/'.$response->json('key'), $response->json('url'));
    }

    public function test_upload_url_rejects_disallowed_extension(): void
    {
        Gate::before(fn (): bool => true);

        $this->actingAs($this->makeUser())
            ->postJson('/admin/documents/upload-url', [
                'filename' => 'malware.exe',
                'size' => 1024,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tipe file tidak diizinkan.');
    }

    public function test_upload_url_rejects_file_over_limit(): void
    {
        Gate::before(fn (): bool => true);

        $this->actingAs($this->makeUser())
            ->postJson('/admin/documents/upload-url', [
                'filename' => 'huge.pdf',
                'size' => DocumentStorage::maxBytes() + 1,
            ])
            ->assertStatus(422);
    }

    public function test_validation_error_requires_existing_allowed_file_within_limit(): void
    {
        $this->assertNotNull(DocumentStorage::validationError(null));
        $this->assertNotNull(DocumentStorage::validationError('documents/not-uploaded.pdf'));

        Storage::disk('r2')->put('documents/bad.exe', 'x');
        $this->assertSame('Tipe file tidak diizinkan.', DocumentStorage::validationError('documents/bad.exe'));

        Storage::disk('r2')->put('documents/ok.pdf', 'x');
        $this->assertNull(DocumentStorage::validationError('documents/ok.pdf'));
    }

    public function test_document_file_controller_redirects_to_r2(): void
    {
        Storage::disk('r2')->put('documents/report.pdf', '%PDF-test');

        $document = Document::create([
            'title' => 'Report',
            'document_type' => 'other',
            'file_path' => 'documents/report.pdf',
        ]);

        $url = URL::temporarySignedRoute(
            'documents.file',
            now()->addMinutes(5),
            ['document' => $document->id],
        );

        $this->get($url)
            ->assertRedirect('https://r2.test/get/documents/report.pdf');
    }

    public function test_document_file_controller_streams_legacy_local_file(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('documents/legacy.pdf', '%PDF-legacy');

        $document = Document::create([
            'title' => 'Legacy',
            'document_type' => 'other',
            'file_path' => 'documents/legacy.pdf',
        ]);

        $url = URL::temporarySignedRoute(
            'documents.file',
            now()->addMinutes(5),
            ['document' => $document->id],
        );

        $this->get($url)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_deleting_document_removes_r2_object(): void
    {
        Storage::disk('r2')->put('documents/remove-me.pdf', 'x');

        $document = Document::create([
            'title' => 'Remove Me',
            'document_type' => 'other',
            'file_path' => 'documents/remove-me.pdf',
        ]);

        $document->delete();

        Storage::disk('r2')->assertMissing('documents/remove-me.pdf');
    }

    public function test_document_file_requires_valid_signature(): void
    {
        $document = Document::create([
            'title' => 'No Signature',
            'document_type' => 'other',
        ]);

        $this->get("/api/documents/{$document->id}/file")->assertForbidden();
    }
}
