<?php

namespace App\Http\Requests;

use App\Models\Schedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $schedule = $this->route('schedule');

        return $schedule instanceof Schedule
            ? $this->user()?->can('update', $schedule) ?? false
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
            'lecturer' => ['nullable', 'string', 'max:120'],
            'day' => ['required', Rule::in(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:100'],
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
            'lecturer' => 'dosen',
            'day' => 'hari',
            'start_time' => 'jam mulai',
            'end_time' => 'jam selesai',
            'room' => 'ruangan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'course_name.required_without' => 'Pilih mata kuliah atau tulis nama mata kuliah baru.',
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
        ];
    }
}
