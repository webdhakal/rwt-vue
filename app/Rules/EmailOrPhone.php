<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EmailOrPhone implements ValidationRule
{
    protected string $type;
    protected ?int $ignoreId;

    public function __construct(string $type = 'email', ?int $ignoreId = null)
    {
        $this->type = $type;
        $this->ignoreId = $ignoreId;
    }

    public function validate(?string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->type === 'email' && ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $fail('The :attribute must be a valid email address.');
            return;
        }

        if ($this->type === 'phone' && ! preg_match('/^\+?\d{10,15}$/', $value)) {
            $fail('The :attribute must be a valid phone number.');
            return;
        }

        $query = DB::table('users')
            ->where($this->type, $value);

        // Only check deleted_at if soft deletes are enabled
        if (Schema::hasColumn('users', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        if ($this->ignoreId) {
            $query->where('id', '!=', $this->ignoreId);
        }

        if ($query->exists()) {
            $fail('The :attribute is already taken.');
        }
    }
}
