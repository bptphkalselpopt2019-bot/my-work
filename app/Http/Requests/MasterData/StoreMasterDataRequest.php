<?php

namespace App\Http\Requests\MasterData;

use App\Support\MasterData\MasterResource;
use Illuminate\Validation\Validator;

class StoreMasterDataRequest extends MasterDataRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return MasterResource::rules($this->resourceKey(), null, 'store');
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            MasterResource::afterValidate($this->resourceKey(), $this->all(), null, $validator);
        });
    }
}
