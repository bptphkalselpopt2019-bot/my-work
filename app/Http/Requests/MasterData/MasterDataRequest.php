<?php

namespace App\Http\Requests\MasterData;

use App\Support\MasterData\MasterResource;
use Illuminate\Foundation\Http\FormRequest;

abstract class MasterDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * Kode master dinormalisasi menjadi huruf besar sebelum validasi unik
     * dijalankan. Tanpa ini, "dinsat" lolos unique rule lalu gagal saat
     * disimpan karena dinormalisasi menjadi "DINSAT".
     */
    protected function prepareForValidation(): void
    {
        $this->merge(MasterResource::normalize($this->resourceKey(), $this->all()));
    }

    protected function resourceKey(): string
    {
        $resource = $this->route('resource');
        abort_unless(is_string($resource) && MasterResource::isKnown($resource), 404);

        return $resource;
    }

    protected function recordId(): ?int
    {
        $record = $this->route('record');

        return is_numeric($record) ? (int) $record : null;
    }
}
