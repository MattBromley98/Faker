<?php

namespace Faker\Provider;

/**
 * Depends on image generation from https://picsum.photos/
 */
class Image extends Base
{
    /**
     * @var string
     */
    public const BASE_URL = 'https://picsum.photos';

    public const FORMAT_JPG = 'jpg';
    public const FORMAT_JPEG = 'jpeg';
    public const FORMAT_PNG = 'png';
    public const FORMAT_WEBP = 'webp';

    /**
     * @var array
     *
     * @deprecated Categories are not supported by picsum.photos
     */
    protected static $categories = [
        'abstract', 'animals', 'business', 'cats', 'city', 'food', 'nightlife',
        'fashion', 'people', 'nature', 'sports', 'technics', 'transport',
    ];

    /**
     * Generate the URL that will return a random image
     *
     * Set randomize to false to get a consistent image based on the seed parameter.
     *
     * @example 'https://picsum.photos/640/480'
     *
     * @param int         $width
     * @param int         $height
     * @param string|null $category Not supported by picsum.photos, kept for backward compatibility
     * @param bool        $randomize If false, uses a seed to get a consistent image
     * @param string|null $word      Used as seed when randomize is false
     * @param bool        $gray      If true, returns a grayscale image
     * @param string      $format    Image format (jpg, jpeg, webp). Note: png returns jpg from picsum.
     *
     * @return string
     */
    public static function imageUrl(
        $width = 640,
        $height = 480,
        $category = null,
        $randomize = true,
        $word = null,
        $gray = false,
        $format = 'jpg'
    ) {
        if ($category !== null) {
            trigger_deprecation(
                'fakerphp/faker',
                '2.0',
                'The $category parameter is deprecated and has no effect. Picsum.photos does not support categories.',
            );
        }

        // Picsum supports jpg and webp formats
        $format = strtolower($format);

        if ($format === 'png' || $format === 'jpeg') {
            $format = 'jpg';
        }

        if (!in_array($format, ['jpg', 'webp'], true)) {
            throw new \InvalidArgumentException(sprintf(
                'Invalid image format "%s". Allowable formats are: jpg, webp',
                $format,
            ));
        }

        // Build the URL
        $url = self::BASE_URL;

        // Use seed for consistent images when randomize is false
        if ($randomize === false) {
            $seed = $word ?? $category ?? 'faker';
            $url .= '/seed/' . urlencode($seed);
        }

        $url .= sprintf('/%d/%d', $width, $height);

        // Add format extension (picsum defaults to jpg)
        if ($format === 'webp') {
            $url .= '.webp';
        }

        // Add grayscale parameter
        if ($gray === true) {
            $url .= '?grayscale';
        }

        return $url;
    }

    /**
     * Download a remote random image to disk and return its location
     *
     * Requires curl, or allow_url_fopen to be on in php.ini.
     *
     * @example '/path/to/dir/13b73edae8443990be1aa8f1a483bc27.jpg'
     *
     * @return bool|string
     */
    public static function image(
        $dir = null,
        $width = 640,
        $height = 480,
        $category = null,
        $fullPath = true,
        $randomize = true,
        $word = null,
        $gray = false,
        $format = 'jpg'
    ) {
        if ($category !== null) {
            trigger_deprecation(
                'fakerphp/faker',
                '2.0',
                'The $category parameter is deprecated and has no effect. Picsum.photos does not support categories.',
            );
        }

        $dir = null === $dir ? sys_get_temp_dir() : $dir; // GNU/Linux / OS X / Windows compatible

        // Validate directory path
        if (!is_dir($dir) || !is_writable($dir)) {
            throw new \InvalidArgumentException(sprintf('Cannot write to directory "%s"', $dir));
        }

        // Generate a random filename. Use the server address so that a file
        // generated at the same time on a different server won't have a collision.
        $name = md5(uniqid(empty($_SERVER['SERVER_ADDR']) ? '' : $_SERVER['SERVER_ADDR'], true));
        $filename = sprintf('%s.%s', $name, $format);
        $filepath = $dir . DIRECTORY_SEPARATOR . $filename;

        $url = static::imageUrl($width, $height, $category, $randomize, $word, $gray, $format);

        // save file
        if (function_exists('curl_exec')) {
            // use cURL
            $fp = fopen($filepath, 'w');
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_FILE, $fp);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            $success = curl_exec($ch) && curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200;
            fclose($fp);
            curl_close($ch);

            if (!$success) {
                unlink($filepath);

                // could not contact the distant URL or HTTP error - fail silently.
                return false;
            }
        } elseif (ini_get('allow_url_fopen')) {
            // use remote fopen() via copy()
            $success = copy($url, $filepath);

            if (!$success) {
                // could not contact the distant URL or HTTP error - fail silently.
                return false;
            }
        } else {
            return new \RuntimeException('The image formatter downloads an image from a remote HTTP server. Therefore, it requires that PHP can request remote hosts, either via cURL or fopen()');
        }

        return $fullPath ? $filepath : $filename;
    }

    public static function getFormats(): array
    {
        return array_keys(static::getFormatConstants());
    }

    public static function getFormatConstants(): array
    {
        return [
            static::FORMAT_JPG => constant('IMAGETYPE_JPEG'),
            static::FORMAT_JPEG => constant('IMAGETYPE_JPEG'),
            static::FORMAT_WEBP => constant('IMAGETYPE_WEBP'),
        ];
    }
}
