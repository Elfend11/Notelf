<?php

namespace App\Http\Requests;

use App\Models\Note;
use App\Support\AttachmentRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $note = $this->route('note');

        return $note instanceof Note
            ? $this->user()?->can('update', $note) ?? false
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
            'content' => ['required', 'string', 'max:20000'],
            'note_date' => ['nullable', 'date'],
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
            'title' => 'judul catatan',
            'content' => 'isi catatan',
            'note_date' => 'tanggal catatan',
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
