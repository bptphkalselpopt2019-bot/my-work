<?php

namespace App\Http\Requests\MasterData;

use App\Support\MasterData\MasterResource;
use Illuminate\Validation\Validator;

class UpdateMasterDataRequest extends MasterDataRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return MasterResource::rules($this->resourceKey(), $this->recordId());
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            MasterResource::afterValidate($this->resourceKey(), $this->all(), $this->recordId(), $validator);
        });
    }
}
