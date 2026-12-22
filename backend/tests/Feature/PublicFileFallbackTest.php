<?php

namespace Tests\Feature;

use App\Support\PublicFileHelper;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicFileFallbackTest extends TestCase
{
    public function test_storage_fallback_route_serves_existing_public_files_and_rejects_missing_or_traversal(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('kandidat-berkas/test-cv.pdf', '%PDF-1.4 dummy content');

        $ok = $this->get('/storage/kandidat-berkas/test-cv.pdf');
        $ok->assertOk();

        $missing = $this->get('/storage/kandidat-berkas/does-not-exist.pdf');
        $missing->assertNotFound();

        $traversal = $this->get('/storage/..%2F..%2F.env');
        $traversal->assertNotFound();

        $presentPayload = PublicFileHelper::previewPayload('CV', 'kandidat-berkas/test-cv.pdf', 'cv');
        $this->assertTrue($presentPayload['exists']);
        $this->assertFalse($presentPayload['is_image']);
        $this->assertSame('kandidat-berkas/test-cv.pdf', $presentPayload['path']);

        $missingPayload = PublicFileHelper::previewPayload('KTP', 'kandidat-berkas/missing-ktp.jpg', 'ktp');
        $this->assertFalse($missingPayload['exists']);
        $this->assertTrue($missingPayload['is_image']);

        $missingBadge = PublicFileHelper::badgeHtml('KTP', 'kandidat-berkas/missing-ktp.jpg');
        $this->assertStringContainsString('doc-badge-missing', $missingBadge);

        $presentBadge = PublicFileHelper::badgeHtml('CV', 'kandidat-berkas/test-cv.pdf');
        $this->assertStringNotContainsString('doc-badge-missing', $presentBadge);
    }
}
