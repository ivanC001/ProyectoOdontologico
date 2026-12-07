<?php

namespace App\Http\Requests\Staff;

use Illuminate\Validation\Rules\File;

class StoreDocumentRequest extends EmployeeOperationRequest
{
    protected string $ability = 'manageDocuments';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['title' => ['required', 'string', 'max:160'], 'document' => ['required', File::types(['pdf', 'jpg', 'jpeg', 'png'])->max(2048)]];
    }
}
