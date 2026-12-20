<?php

use App\Support\CsvExport;

test('ekspor CSV menetralisir sel berbentuk rumus', function () {
    expect(CsvExport::sanitizeCell('=SUM(A1:A9)'))->toBe("'=SUM(A1:A9)")
        ->and(CsvExport::sanitizeCell('+cmd'))->toBe("'+cmd")
        ->and(CsvExport::sanitizeCell('-cmd'))->toBe("'-cmd")
        ->and(CsvExport::sanitizeCell('@SUM'))->toBe("'@SUM")
        ->and(CsvExport::sanitizeCell("\t=1+1"))->toBe("'\t=1+1");
});

test('ekspor CSV tidak mengubah angka dan teks biasa', function () {
    expect(CsvExport::sanitizeCell(-5))->toBe('-5')
        ->and(CsvExport::sanitizeCell(12.5))->toBe('12.5')
        ->and(CsvExport::sanitizeCell('Pestisida A'))->toBe('Pestisida A')
        ->and(CsvExport::sanitizeCell(null))->toBe('');
});
