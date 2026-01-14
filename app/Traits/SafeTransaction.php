<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Throwable;

trait SafeTransaction
{
    public function safeSave(): bool
    {
        DB::beginTransaction();

        try {
            $result = $this->save();
            DB::commit();
            return $result;
        } catch (Throwable $e) {
            DB::rollBack();
            report($e); // or log($e->getMessage())
            return false;
        }
    }

    public function safeUpdate(array $data): bool
    {
        DB::beginTransaction();

        try {
            $this->fill($data);
            $result = $this->save();
            DB::commit();
            return $result;
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);
            return false;
        }
    }

    public function safeDelete(): bool
    {
        DB::beginTransaction();

        try {
            $result = $this->delete();
            DB::commit();
            return $result;
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);
            return false;
        }
    }
}
