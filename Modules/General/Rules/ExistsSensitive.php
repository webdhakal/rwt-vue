<?php

namespace Modules\General\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

class ExistsSensitive implements ValidationRule
{
    protected string $table;
    protected string $column;

    public function __construct(string $table, ?string $column = null)
    {
        $this->table  = $table;
        $this->column = $column;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (empty($this->table)) {
            $fail("Table name is missing for {$attribute}.");
        }

        $column = $this->column ?? $attribute;

        // match exact as not fiXed = fixed 
        $exists = DB::table($this->table)
            ->whereRaw("`{$column}` COLLATE utf8mb4_bin = ?", [$value])
            ->exists();

        if (! $exists) {
            $fail("The selected {$attribute} is invalid.");
        }
    }
}
