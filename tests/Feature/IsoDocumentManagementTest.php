<?php

use App\Models\IsoDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function isoDocumentAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

function isoDocumentPayload(array $overrides = []): array
{
    return array_merge([
        'document_type' => 'panduan_mutu',
        'code' => 'PM-LAB-001',
        'title' => 'Panduan Mutu Laboratorium',
        'clause' => 'Klausul 4-8',
        'revision' => '00',
        'effective_date' => null,
        'status' => 'draft',
        'description' => 'Dokumen panduan mutu untuk pengelolaan laboratorium.',
        'file' => UploadedFile::fake()->createWithContent(
            'panduan-mutu.pdf',
            "%PDF-1.4\nDokumen uji ISO\n",
        ),
    ], $overrides);
}

test('admin can privately store, list, download, and archive an iso document', function () {
    Storage::fake('local');
    $admin = isoDocumentAdmin();

    $this->actingAs($admin)
        ->post(route('iso-17025.documents.store'), isoDocumentPayload())
        ->assertRedirect();

    $document = IsoDocument::query()->firstOrFail();

    expect($document->document_type)->toBe('panduan_mutu')
        ->and($document->revision)->toBe('00')
        ->and($document->uploaded_by)->toBe($admin->id)
        ->and($document->sha256)->toHaveLength(64);

    expect(Storage::disk('local')->exists($document->file_path))->toBeTrue();

    $this->actingAs($admin)
        ->get(route('iso-17025.documents.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/documents')
            ->has('documents.data', 1)
            ->where('documents.data.0.code', 'PM-LAB-001'));

    $this->actingAs($admin)
        ->get(route('iso-17025.documents.download', $document))
        ->assertDownload('panduan-mutu.pdf');

    $this->actingAs($admin)
        ->patch(route('iso-17025.documents.archive', $document))
        ->assertRedirect();

    expect($document->fresh()->status)->toBe('arsip');
    expect(Storage::disk('local')->exists($document->file_path))->toBeTrue();
});

test('iso document code and revision must be unique', function () {
    Storage::fake('local');
    $admin = isoDocumentAdmin();

    $this->actingAs($admin)
        ->post(route('iso-17025.documents.store'), isoDocumentPayload())
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('iso-17025.documents.store'), isoDocumentPayload([
            'title' => 'Panduan Mutu Duplikat',
        ]))
        ->assertSessionHasErrors('code');

    expect(IsoDocument::query()->count())->toBe(1);
});

test('a newly effective revision archives the previous effective revision', function () {
    Storage::fake('local');
    $admin = isoDocumentAdmin();

    $this->actingAs($admin)
        ->post(route('iso-17025.documents.store'), isoDocumentPayload([
            'status' => 'berlaku',
            'effective_date' => '2026-01-01',
        ]))
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('iso-17025.documents.store'), isoDocumentPayload([
            'revision' => '01',
            'status' => 'berlaku',
            'effective_date' => '2026-11-11',
        ]))
        ->assertRedirect();

    expect(IsoDocument::query()->where('revision', '00')->value('status'))
        ->toBe('arsip')
        ->and(IsoDocument::query()->where('revision', '01')->value('status'))
        ->toBe('berlaku');
});

test('petugas cannot access iso document management', function () {
    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($petugas)
        ->get(route('iso-17025.documents.index'))
        ->assertForbidden();
});
