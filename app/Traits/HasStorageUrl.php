<?php

namespace App\Traits;

use Illuminate\Support\Facades\Storage;

trait HasStorageUrl
{
    /**
     * Initialize the trait by merging appends
     */
    protected function initializeHasStorageUrl()
    {
        $this->append(['image', 'thumb']);
    }

    /**
     * Generate URL for file based on storage disk configuration
     *
     * This method handles URL generation for different configurations:
     * - If USE_STORAGE_URL=true: Uses Storage::url() (direct storage URLs)
     * - If USE_STORAGE_URL=false: Uses route('product.image') (FPM-based route)
     * - Optionally applies WSRV CDN processing when requested
     *
     * @param string $path The file path
     * @param string|null $filename The filename
     * @param bool $useCdn Whether to apply WSRV CDN processing
     * @param array $cdnParams WSRV parameters (width, height, output format, etc.)
     * @return string|null The generated URL or null if filename is empty
     */
    protected function generateStorageUrl($path, ?string $filename = null, bool $useCdn = false, array $cdnParams = []): ?string
    {
        // Return null if filename is empty
        if (empty($filename)) {
            return null;
        }

        $fullPath = str_replace('\\', '/', $path . $filename);

        // Generate base URL based on configuration
        if (config('services.images.use_storage_url', true)) {
            $url = Storage::url($fullPath);
            // Ensure the URL also has proper separators
            $url = str_replace('\\', '/', $url);
        } else {
            // Use route-based URL (FPM-based route)
            $url = route('product.image', $filename);
        }

        // Apply WSRV CDN if requested and properly configured
        if ($useCdn) {
            $wsrvHost = config('services.wsrv.host', '//wsrv.nl');

            if ($wsrvHost) {
                $params = array_merge([
                    'w' => 300,
                    'h' => 300,
                    'output' => 'webp'
                ], $cdnParams);

                $queryString = http_build_query($params) . '&url=' . rawurlencode($url);
                return rtrim($wsrvHost, '/') . '/?' . $queryString;
            }
            // If WSRV host not configured, fallback to regular URL
        }

        return $url;
    }

    /**
     * Get the base image URL
     *
     * @return string|null
     */
    public function getImageAttribute(): ?string
    {
        return $this->generateStorageUrl($this->path, $this->name);
    }

    /**
     * Get the thumbnail URL with optional CDN
     *
     * @return string|null
     */
    public function getThumbAttribute(): ?string
    {
        return $this->generateStorageUrl(
            $this->path,
            $this->name,
            config('services.wsrv.enabled', false), // Use CDN based on config
            ['w' => 300, 'h' => 300, 'output' => 'webp']
        );
    }
}
