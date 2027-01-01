<?php

namespace App\Http\Requests;

use App\Models\Task;
use App\Support\AttachmentRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task
            ? $this->user()?->can('update', $task) ?? false
            : $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'course_id' => [
                'nullable',
                'integer',
                Rule::exists('courses', 'id')->where('user_id', $this->user()->id),
            ],
            'course_name' => ['nullable', 'string', 'max:120', 'required_without:course_id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'deadline' => ['required', 'date'],
            'status' => ['nullable', Rule::in(Task::STATUSES)],
            'progress' => ['nullable', 'integer', 'between:0,100'],
            'attachment' => AttachmentRules::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'course_id' => 'mata kuliah',
            'course_name' => 'mata kuliah',
            'title' => 'judul tugas',
            'description' => 'deskripsi',
            'deadline' => 'tenggat',
            'status' => 'status',
            'progress' => 'progres',
            'attachment' => 'lampiran',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge([
            'course_name.required_without' => 'Pilih mata kuliah atau tulis nama mata kuliah baru.',
        ], AttachmentRules::messages());
    }
}
