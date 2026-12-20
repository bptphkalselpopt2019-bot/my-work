<?php

namespace App\Http\Requests\MasterData;

class UpdateMasterStatusRequest extends MasterDataRequest
{
    /**
     * Perubahan status hanya membawa is_active, jadi tidak boleh melalui
     * normalisasi penuh master (yang mengharapkan field code/name).
     */
    protected function prepareForValidation(): void
    {
        // Sengaja kosong.
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}
