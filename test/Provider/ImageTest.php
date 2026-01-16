<?php

declare(strict_types=1);

namespace Faker\Test\Provider;

use Faker\Provider\Image;
use Faker\Test\TestCase;

final class ImageTest extends TestCase
{
    public function testImageUrlUses640x680AsTheDefaultSize(): void
    {
        self::assertMatchesRegularExpression(
            '#^https://picsum\.photos/640/480#',
            Image::imageUrl(),
        );
    }

    public function testImageUrlAcceptsCustomWidthAndHeight(): void
    {
        self::assertMatchesRegularExpression(
            '#^https://picsum\.photos/800/400#',
            Image::imageUrl(800, 400),
        );
    }

    /**
     * @group legacy
     */
    public function testImageUrlAcceptsCustomCategory(): void
    {
        // Category is not supported by picsum.photos, but is used as seed when randomize=false
        self::assertMatchesRegularExpression(
            '#^https://picsum\.photos/seed/nature/800/400#',
            Image::imageUrl(800, 400, 'nature', false),
        );
    }

    /**
     * @group legacy
     */
    public function testImageUrlAcceptsCustomText(): void
    {
        // Word is used as seed when randomize=false
        self::assertMatchesRegularExpression(
            '#^https://picsum\.photos/seed/Faker/800/400#',
            Image::imageUrl(800, 400, 'nature', false, 'Faker'),
        );
    }

    /**
     * @group legacy
     */
    public function testImageUrlReturnsLinkToRegularImageWhenGrayIsFalse(): void
    {
        $imageUrl = Image::imageUrl(
            800,
            400,
            'nature',
            false,
            'Faker',
            false,
        );

        self::assertMatchesRegularExpression(
            '#^https://picsum\.photos/seed/Faker/800/400$#',
            $imageUrl,
        );
    }

    /**
     * @group legacy
     */
    public function testImageUrlReturnsLinkToRegularImageWhenGrayIsTrue(): void
    {
        $imageUrl = Image::imageUrl(
            800,
            400,
            'nature',
            false,
            'Faker',
            true,
        );

        self::assertMatchesRegularExpression(
            '#^https://picsum\.photos/seed/Faker/800/400\?grayscale$#',
            $imageUrl,
        );
    }

    public function testImageUrlReturnsRandomImageByDefault(): void
    {
        // Picsum returns random images by default (no seed in URL)
        $url = Image::imageUrl(800, 400);

        self::assertMatchesRegularExpression(
            '#^https://picsum\.photos/800/400$#',
            $url,
        );
        self::assertStringNotContainsString('seed', $url);
    }

    /**
     * @group legacy
     */
    public function testImageUrlThrowsExceptionOnInvalidImageFormat(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Image::imageUrl(
            800,
            400,
            'nature',
            false,
            'Faker',
            true,
            'foo',
        );
    }

    public function testImageUrlAcceptsDifferentImageFormats(): void
    {
        // Test jpg format (default for picsum)
        $imageUrl = Image::imageUrl(800, 400, null, false, 'Faker', true, 'jpg');
        self::assertMatchesRegularExpression(
            '#^https://picsum\.photos/seed/Faker/800/400\?grayscale$#',
            $imageUrl,
        );

        // Test webp format
        $imageUrl = Image::imageUrl(800, 400, null, false, 'Faker', true, 'webp');
        self::assertMatchesRegularExpression(
            '#^https://picsum\.photos/seed/Faker/800/400\.webp\?grayscale$#',
            $imageUrl,
        );

        // Test png is converted to jpg
        $imageUrl = Image::imageUrl(800, 400, null, false, 'Faker', false, 'png');
        self::assertMatchesRegularExpression(
            '#^https://picsum\.photos/seed/Faker/800/400$#',
            $imageUrl,
        );
    }

    public function testDownloadWithDefaults(): void
    {
        self::checkUrlConnection(Image::BASE_URL);

        $file = Image::image(sys_get_temp_dir());
        self::assertFileExists($file);

        self::checkImageProperties($file, 640, 480, 'jpg');
    }

    public function testDownloadWithDifferentImageFormats(): void
    {
        self::checkUrlConnection(Image::BASE_URL);

        // Test jpg format
        $width = 800;
        $height = 400;
        $file = Image::image(
            sys_get_temp_dir(),
            $width,
            $height,
            null,
            true,
            false,
            'Faker',
            true,
            'jpg',
        );
        self::assertFileExists($file);
        self::checkImageProperties($file, $width, $height, 'jpg');

        // Test webp format
        $file = Image::image(
            sys_get_temp_dir(),
            $width,
            $height,
            null,
            true,
            false,
            'Faker',
            true,
            'webp',
        );
        self::assertFileExists($file);
        self::checkImageProperties($file, $width, $height, 'webp');
    }

    private static function checkImageProperties(
        string $file,
        int $width,
        int $height,
        string $format
    ): void {
        if (function_exists('getimagesize')) {
            $imageConstants = Image::getFormatConstants();
            [$actualWidth, $actualHeight, $type, $attr] = getimagesize($file);
            self::assertEquals($width, $actualWidth);
            self::assertEquals($height, $actualHeight);
            self::assertEquals($imageConstants[$format], $type);
        } else {
            self::assertEquals($format, pathinfo($file, PATHINFO_EXTENSION));
        }

        if (file_exists($file)) {
            unlink($file);
        }
    }

    private static function checkUrlConnection(string $url): void
    {
        $curlPing = curl_init($url);
        curl_setopt($curlPing, CURLOPT_TIMEOUT, 5);
        curl_setopt($curlPing, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($curlPing, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curlPing, CURLOPT_FOLLOWLOCATION, true);
        $data = curl_exec($curlPing);
        $httpCode = curl_getinfo($curlPing, CURLINFO_HTTP_CODE);
        curl_close($curlPing);

        if ($httpCode < 200 || $httpCode > 300) {
            self::markTestSkipped(sprintf('"%s" is offline, skipping test', $url));
        }
    }
}
