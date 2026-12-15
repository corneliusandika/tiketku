<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Aturan upload poster: tipe dibaca dari isi file, bukan dari ekstensi.
 *
 * @internal
 */
final class PosterUploadTest extends CIUnitTestCase
{
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        helper('tiketin');
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    private function tempFile(string $content, string $ext): string
    {
        $path = tempnam(sys_get_temp_dir(), 'poster') . '.' . $ext;
        file_put_contents($path, $content);
        $this->files[] = $path;

        return $path;
    }

    private function mimeOf(string $path): string
    {
        return (string) (new finfo(FILEINFO_MIME_TYPE))->file($path);
    }

    private function png(): string
    {
        $image = imagecreatetruecolor(40, 60);
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    public function testRealImagesAreAccepted(): void
    {
        $png = $this->tempFile($this->png(), 'png');

        $this->assertSame('image/png', $this->mimeOf($png));
        $this->assertTrue(poster_is_acceptable(filesize($png), $this->mimeOf($png)));
        $this->assertTrue(poster_is_acceptable(1000, 'image/jpeg'));
        $this->assertTrue(poster_is_acceptable(1000, 'image/webp'));
    }

    public function testScriptDisguisedAsImageIsRejected(): void
    {
        $fake = $this->tempFile('<?php echo "halo"; ?>', 'jpg');

        $this->assertNotSame('image/jpeg', $this->mimeOf($fake));
        $this->assertFalse(poster_is_acceptable(filesize($fake), $this->mimeOf($fake)));
    }

    public function testOtherTypesAreRejected(): void
    {
        $this->assertFalse(poster_is_acceptable(1000, 'image/gif'));
        $this->assertFalse(poster_is_acceptable(1000, 'image/svg+xml'));
        $this->assertFalse(poster_is_acceptable(1000, 'application/pdf'));
    }

    public function testSizeLimit(): void
    {
        $limit = tiketin_config()->maxPosterSize * 1024;

        $this->assertTrue(poster_is_acceptable($limit, 'image/png'));
        $this->assertFalse(poster_is_acceptable($limit + 1, 'image/png'));
        $this->assertFalse(poster_is_acceptable(0, 'image/png'));
    }
}
