<?php

namespace App\Http\Requests;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge(['name' => trim((string) $this->input('name'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $routeCourse = $this->route('course');
        $courseId = $routeCourse instanceof Course ? $routeCourse->getKey() : $routeCourse;

        return [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('courses', 'name')
                    ->where('user_id', $this->user()->id)
                    ->ignore($courseId),
            ],
            'code' => ['nullable', 'string', 'max:30'],
            'lecturer' => ['nullable', 'string', 'max:120'],
            'sks' => ['nullable', 'integer', 'between:1,24'],
            'semester' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama mata kuliah',
            'code' => 'kode mata kuliah',
            'lecturer' => 'dosen',
            'sks' => 'SKS',
            'semester' => 'semester',
            'description' => 'deskripsi',
        ];
    }
}
