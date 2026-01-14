<?php

namespace App\Media;

use App\Services\EncryptionService;
use Spatie\MediaLibrary\Conversions\Conversion;
use Spatie\MediaLibrary\Support\FileNamer\FileNamer;

class CustomFileNameGenerator extends FileNamer
{
    public function __construct(private EncryptionService $encryptionService)
    {
        $this->encryptionService = $encryptionService;
    }

    public function originalFileName(string $fileName): string
    {
        request()->merge(['original_file_name' => $fileName]);
        return $this->encryptionService->encrypt($fileName);
    }

    public function conversionFileName(string $fileName, Conversion $conversion): string
    {
        return $this->encryptionService->encrypt($fileName) . '-' . $conversion->getName();
    }

    public function responsiveFileName(string $fileName): string
    {
        return $this->encryptionService->encrypt($fileName) . '//responsive/';
    }
}
