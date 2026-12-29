<?php

namespace App\Http\Requests;

use App\Services\ImageProxyAllowlistService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ImageProxyHostsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('pengaturan-settings-edit') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'hosts' => ['nullable', 'array'],
            'hosts.*' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $invalid = $this->parsed()['invalid'];

            if ($invalid !== []) {
                $validator->errors()->add('hosts', 'Host tidak valid: '.implode(', ', $invalid));
            }
        });
    }

    /**
     * Host yang sudah dinormalisasi, unik, dan terurut.
     *
     * @return string[]
     */
    public function hosts(): array
    {
        return $this->parsed()['hosts'];
    }

    /**
     * @return array{hosts: string[], invalid: string[]}
     */
    private function parsed(): array
    {
        $inputs = $this->input('hosts', []);

        if (! is_array($inputs)) {
            return ['hosts' => [], 'invalid' => []];
        }

        return app(ImageProxyAllowlistService::class)->parseHosts($inputs);
    }
}
