<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

declare(strict_types=1);

namespace qtype_unibio\local\image;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\image\painter::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\image\source::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\image\tilt::class)]
/**
 * Tests of images drawn anew.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\image\painter
 * @covers     \qtype_unibio\local\image\source
 * @covers     \qtype_unibio\local\image\tilt
 */
final class painter_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Store an image and read it.
     *
     * @param string $name File name.
     * @param string $content Content.
     * @return source
     */
    private function source(string $name, string $content): source {
        $place = ['contextid' => \context_system::instance()->id, 'component' => 'qtype_unibio', 'filearea' => 'test'];
        $record = $place + ['itemid' => 0, 'filepath' => '/', 'filename' => $name];
        return source::read(get_file_storage()->create_file_from_string($record, $content));
    }

    /**
     * An image of 400 x 300 pixels with dark squares around the given points.
     *
     * @param array[] $points Points.
     * @param string $type "png" or "jpeg".
     * @return string Content of the file.
     */
    private function image(array $points, string $type = 'png'): string {
        $image = imagecreatetruecolor(400, 300);
        imagefill($image, 0, 0, imagecolorallocate($image, 240, 230, 220));
        foreach ($points as [$x, $y]) {
            imagefilledrectangle($image, $x - 6, $y - 6, $x + 6, $y + 6, imagecolorallocate($image, 0, 0, 0));
        }
        ob_start();
        $type === 'png' ? imagepng($image) : imagejpeg($image, null, 95);
        return ob_get_clean();
    }

    public function test_far_too_large_images_are_not_drawn(): void {
        // One bit for each pixel, all of them black: a small file for 36 million pixels.
        [$width, $height] = [9000, 4000];
        $chunk = static fn(string $type, string $data): string =>
            pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
        $content = "\x89PNG\r\n\x1a\n" . $chunk('IHDR', pack('NNCCCCC', $width, $height, 1, 0, 0, 0, 0))
            . $chunk('IDAT', gzcompress(str_repeat("\0", $height * (1 + intdiv($width, 8))))) . $chunk('IEND', '');
        $source = $this->source('huge.png', $content);
        $this->assertSame([$width, $height], [$source->width, $source->height]);
        $this->expectExceptionObject(new \moodle_exception('error:imagebroken', 'qtype_unibio', '', 'huge.png'));
        painter::paint($source, null, '');
    }

    /**
     * Middle of the dark pixels near a point.
     *
     * @param \GdImage $image Image.
     * @param float $x Horizontal position.
     * @param float $y Vertical position.
     * @return float[] Horizontal and vertical position.
     */
    private function middle_of_dark(\GdImage $image, float $x, float $y): array {
        [$sumx, $sumy, $count] = [0, 0, 0];
        for ($i = max(0, (int)$x - 15); $i <= min(imagesx($image) - 1, (int)$x + 15); $i++) {
            for ($j = max(0, (int)$y - 15); $j <= min(imagesy($image) - 1, (int)$y + 15); $j++) {
                if (imagecolorsforindex($image, imagecolorat($image, $i, $j))['green'] < 100) {
                    $sumx += $i;
                    $sumy += $j;
                    $count++;
                }
            }
        }
        $this->assertGreaterThan(100, $count);
        return [$sumx / $count, $sumy / $count];
    }

    /**
     * Seeds that turn to both sides.
     *
     * @return array[]
     */
    public static function seed_provider(): array {
        return array_map(static fn(int $number): array => ["seed $number"], range(1, 8));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('seed_provider')]
    /**
     * The numbers for the script say where a point of the uploaded image is shown.
     *
     * @dataProvider seed_provider
     * @param string $seed Seed.
     */
    public function test_tilt_and_drawing_agree(string $seed): void {
        $points = [[10, 10], [390, 12], [200, 150], [12, 288], [388, 290]];
        $tilt = new tilt($seed, 400, 300);
        $image = imagecreatefromstring(painter::paint($this->source('a.png', $this->image($points)), $tilt, ''));
        $this->assertSame([$tilt->shownwidth, $tilt->shownheight], [imagesx($image), imagesy($image)]);
        $this->assertGreaterThanOrEqual(0.5, abs($tilt->angle));
        $this->assertLessThanOrEqual(1.5, abs($tilt->angle));
        [$a, $b, $c, $d, $e, $f, $width, $height] = $tilt->frame();
        $this->assertEquals([400, 300], [$width, $height]);
        foreach ($points as [$x, $y]) {
            $shown = [$a * $x + $c * $y + $e, $b * $x + $d * $y + $f];
            $found = $this->middle_of_dark($image, ...$shown);
            $this->assertEqualsWithDelta($shown[0], $found[0], 0.75);
            $this->assertEqualsWithDelta($shown[1], $found[1], 0.75);
        }
        // The space around the image has its colour, without a line between them.
        for ($y = 0; $y < 30; $y++) {
            $colour = imagecolorsforindex($image, imagecolorat($image, 100, $y));
            $this->assertEqualsWithDelta([240, 230, 220], array_slice(array_values($colour), 0, 3), 3);
        }
    }

    public function test_tilt_depends_on_the_seed_only(): void {
        $this->assertEquals(new tilt('a', 400, 300), new tilt('a', 400, 300));
        $angles = [];
        foreach (range(1, 30) as $number) {
            $angles[] = (new tilt("seed $number", 400, 300))->angle;
        }
        $this->assertGreaterThan(20, count(array_unique($angles)));
        $this->assertLessThan(0, min($angles));
        $this->assertGreaterThan(0, max($angles));
    }

    /**
     * Where the marked corner of an upright image is in the file, by orientation.
     *
     * @return array[]
     */
    public static function orientation_provider(): array {
        return [
            'upright' => [1, [20, 30], [400, 300], [20, 30]],
            'mirrored' => [2, [20, 30], [400, 300], [379, 30]],
            'upside down' => [3, [20, 30], [400, 300], [379, 269]],
            'upside down, mirrored' => [4, [20, 30], [400, 300], [20, 269]],
            'on its side, mirrored' => [5, [20, 30], [300, 400], [30, 20]],
            'turned to the left' => [6, [20, 30], [300, 400], [269, 20]],
            'on the other side, mirrored' => [7, [20, 30], [300, 400], [269, 379]],
            'turned to the right' => [8, [20, 30], [300, 400], [30, 379]],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('orientation_provider')]
    /**
     * Photos are turned as browsers do it, and the note in the file is gone.
     *
     * @dataProvider orientation_provider
     * @param int $orientation Orientation in the file.
     * @param int[] $point Marked point in the file.
     * @param int[] $size Size of the upright image.
     * @param int[] $expected Marked point in the upright image.
     */
    public function test_photos_are_turned(int $orientation, array $point, array $size, array $expected): void {
        if (!function_exists('exif_read_data')) {
            $this->markTestSkipped('Needs the exif extension.');
        }
        $tiff = "II*\0" . pack('V', 8) . pack('v', 1) . pack('vvVvv', 0x0112, 3, 1, $orientation, 0) . pack('V', 0);
        $exif = "Exif\0\0" . $tiff . 'SECRET PLACE';
        $jpeg = $this->image([$point], 'jpeg');
        $jpeg = substr($jpeg, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($jpeg, 2);
        $source = $this->source('photo.jpg', $jpeg);
        $this->assertSame($size, [$source->width, $source->height]);
        $content = painter::paint($source, null, '');
        $this->assertStringNotContainsString('SECRET', $content);
        $this->assertStringNotContainsString('Exif', $content);
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($content)[2]);
        $image = imagecreatefromstring($content);
        $this->assertSame($size, [imagesx($image), imagesy($image)]);
        $found = $this->middle_of_dark($image, ...$expected);
        $this->assertEqualsWithDelta($expected[0], $found[0], 1);
        $this->assertEqualsWithDelta($expected[1], $found[1], 1);
    }

    public function test_texts_in_png_files_are_removed(): void {
        $chunk = "tEXtTitle\0Glomerulus";
        $png = $this->image([]);
        // After the header of 8 bytes and the first chunk of 25.
        $png = substr($png, 0, 33) . pack('N', strlen($chunk) - 4) . $chunk . pack('N', crc32($chunk)) . substr($png, 33);
        $this->assertStringContainsString('Glomerulus', $png);
        $this->assertStringNotContainsString('Glomerulus', painter::paint($this->source('a.png', $png), null, ''));
    }

    /**
     * A single transparent pixel within an image is not filled.
     */
    public function test_transparent_parts_stay_transparent(): void {
        $image = imagecreatetruecolor(200, 160);
        imagealphablending($image, false);
        imagefill($image, 0, 0, imagecolorallocate($image, 50, 100, 200));
        imagesetpixel($image, 103, 84, imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagesavealpha($image, true);
        ob_start();
        imagepng($image);
        $source = $this->source('hole.png', ob_get_clean());
        $image = imagecreatefromstring(painter::paint($source, new tilt('a', 200, 160), ''));
        $transparent = 0;
        for ($x = 0; $x < imagesx($image); $x++) {
            for ($y = 0; $y < imagesy($image); $y++) {
                $transparent += imagecolorsforindex($image, imagecolorat($image, $x, $y))['alpha'] === 127 ? 1 : 0;
            }
        }
        $this->assertGreaterThan(0, $transparent);
        $this->assertLessThan(10, $transparent);
    }

    public function test_transparent_images_stay_transparent(): void {
        $image = imagecreate(100, 80);
        imagecolortransparent($image, imagecolorallocate($image, 1, 2, 3));
        imagefilledrectangle($image, 40, 30, 60, 50, imagecolorallocate($image, 200, 0, 0));
        ob_start();
        imagegif($image);
        $source = $this->source('a.gif', ob_get_clean());
        $content = painter::paint($source, new tilt('a', 100, 80), '');
        $this->assertSame(IMAGETYPE_PNG, getimagesizefromstring($content)[2]);
        $image = imagecreatefromstring($content);
        $colour = static fn(int $x, int $y): array => imagecolorsforindex($image, imagecolorat($image, $x, $y));
        $this->assertSame(127, $colour(0, 0)['alpha']);
        $this->assertGreaterThan(120, $colour(20, 20)['alpha']);
        $this->assertSame(0, $colour(intdiv(imagesx($image), 2), intdiv(imagesy($image), 2))['alpha']);
    }

    public function test_watermark_is_faint_and_everywhere(): void {
        if (!painter::can_write()) {
            $this->markTestSkipped('Needs FreeType.');
        }
        $source = $this->source('a.png', $this->image([]));
        $image = imagecreatefromstring(painter::paint($source, null, "1042-3-7FA\nÄnne Özil"));
        $changed = array_fill(0, 6, 0);
        for ($x = 0; $x < 400; $x++) {
            for ($y = 0; $y < 300; $y++) {
                $colour = imagecolorsforindex($image, imagecolorat($image, $x, $y));
                $difference = abs($colour['red'] - 240);
                $this->assertLessThan(80, $difference);
                $changed[intdiv($x, 134) + 3 * intdiv($y, 150)] += $difference > 10 ? 1 : 0;
            }
        }
        $this->assertGreaterThan(50, min($changed));
    }

    public function test_file_that_is_no_image(): void {
        $record = ['contextid' => \context_system::instance()->id, 'component' => 'qtype_unibio', 'filearea' => 'test'];
        $record += ['itemid' => 0, 'filepath' => '/', 'filename' => 'a.png'];
        $this->assertNull(source::read(get_file_storage()->create_file_from_string($record, str_repeat('text ', 20))));
        // The beginning is enough to know the size, but not to draw the image.
        $damaged = $this->source('b.png', substr($this->image([]), 0, 40) . str_repeat('x', 500));
        $this->expectException(\moodle_exception::class);
        painter::paint($damaged, null, '');
    }
}
