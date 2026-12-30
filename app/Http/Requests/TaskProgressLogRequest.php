<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

class TaskProgressLogRequest extends FormRequest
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
            'log_date' => ['nullable', 'date', 'before_or_equal:today'],
            'progress' => ['nullable', 'integer', 'between:0,100'],
            'activity' => ['required', 'string', 'max:2000'],
            'result' => ['nullable', 'string', 'max:2000'],
            'obstacle' => ['nullable', 'string', 'max:2000'],
            'next_plan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'log_date' => 'tanggal log',
            'progress' => 'progres',
            'activity' => 'aktivitas',
            'result' => 'hasil',
            'obstacle' => 'kendala',
            'next_plan' => 'rencana berikutnya',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'log_date.before_or_equal' => 'Tanggal log tidak boleh melewati hari ini.',
        ];
    }
}
