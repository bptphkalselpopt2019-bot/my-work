<?php

use App\Models\User;

test('admin can download the commodity import template with importable columns', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($admin)
        ->get(route('commodities.import-template'))
        ->assertOk()
        ->assertDownload('template-impor-komoditas.xlsx');

    $content = $response->streamedContent();

    $temporaryFile = tempnam(sys_get_temp_dir(), 'commodity-import-template-');
    file_put_contents($temporaryFile, $content);

    try {
        $zip = new ZipArchive;
        expect($zip->open($temporaryFile))->toBeTrue();

        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        expect($sheet)
            ->toContain('Kode')
            ->toContain('Nama Komoditas')
            ->toContain('Nama Ilmiah')
            ->toContain('Kategori')
            ->toContain('Populasi per Ha')
            ->toContain('Keterangan')
            ->toContain('Status');
    } finally {
        @unlink($temporaryFile);
    }
});
