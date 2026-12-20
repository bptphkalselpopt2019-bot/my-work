<?php

use App\Models\IsoExternalDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function isoExternalAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

function isoExternalPayload(array $overrides = []): array
{
    return array_merge([
        'classification' => 'standar',
        'title' => 'ISO/IEC 17025:2017',
        'document_number' => 'ISO/IEC 17025:2017',
        'publisher' => 'International Organization for Standardization',
        'edition' => 'Edisi 2017',
        'published_date' => '2017-11-29',
        'effective_date' => '2018-11-29',
        'acquired_on' => '2026-11-11',
        'acquisition_method' => 'situs_web',
        'source_name' => 'Katalog standar resmi',
        'source_url' => 'https://example.org/standards/17025',
        'review_due_date' => '2027-11-11',
        'status' => 'berlaku',
        'notes' => 'Acuan eksternal untuk sistem manajemen laboratorium.',
        'file' => UploadedFile::fake()->createWithContent(
            'iso-17025.pdf',
            "%PDF-1.4\nDokumen standar uji\n",
        ),
    ], $overrides);
}

test('admin can register and download an external iso document with acquisition details', function () {
    Storage::fake('local');
    $admin = isoExternalAdmin();

    $this->actingAs($admin)
        ->post(route('iso-17025.external-documents.store'), isoExternalPayload())
        ->assertRedirect();

    $document = IsoExternalDocument::query()->firstOrFail();

    expect($document->classification)->toBe('standar')
        ->and($document->document_number)->toBe('ISO/IEC 17025:2017')
        ->and($document->acquired_on->format('Y-m-d'))->toBe('2026-11-11')
        ->and($document->acquisition_method)->toBe('situs_web')
        ->and($document->source_name)->toBe('Katalog standar resmi')
        ->and($document->acquired_by)->toBe($admin->id)
        ->and($document->sha256)->toHaveLength(64);

    expect(Storage::disk('local')->exists($document->file_path))->toBeTrue();

    $this->actingAs($admin)
        ->get(route('iso-17025.external-documents.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/external-documents')
            ->has('documents.data', 1)
            ->where('documents.data.0.acquired_on', '2026-11-11')
            ->where('documents.data.0.classification_label', 'Standar'));

    $this->actingAs($admin)
        ->get(route('iso-17025.external-documents.download', $document))
        ->assertDownload('iso-17025.pdf');

    $this->actingAs($admin)
        ->patch(route('iso-17025.external-documents.archive', $document))
        ->assertRedirect();

    expect($document->fresh()->status)->toBe('arsip');
    expect(Storage::disk('local')->exists($document->file_path))->toBeTrue();
});

test('external iso document requires an acquisition date', function () {
    Storage::fake('local');

    $this->actingAs(isoExternalAdmin())
        ->post(route('iso-17025.external-documents.store'), isoExternalPayload([
            'acquired_on' => '',
        ]))
        ->assertSessionHasErrors('acquired_on');

    expect(IsoExternalDocument::query()->exists())->toBeFalse();
});

test('petugas cannot access external iso documents', function () {
    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($petugas)
        ->get(route('iso-17025.external-documents.index'))
        ->assertForbidden();
});
