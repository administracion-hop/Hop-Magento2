<?php

namespace Hop\Envios\Test\Unit\Plugin\Shipping;

use Hop\Envios\Plugin\Shipping\LabelGeneratorPlugin;
use PHPUnit\Framework\TestCase;

class LabelGeneratorPluginTest extends TestCase
{
    private function toJpeg(string $imageData): ?string
    {
        $plugin = (new \ReflectionClass(LabelGeneratorPlugin::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(LabelGeneratorPlugin::class, 'toJpeg');
        return $method->invoke($plugin, $imageData);
    }

    public function testTransparentPngBecomesJpegWithWhiteBackground(): void
    {
        $image = imagecreatetruecolor(40, 60);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        ob_start();
        imagepng($image);
        $jpeg = $this->toJpeg((string)ob_get_clean());

        $this->assertNotNull($jpeg);
        $info = getimagesizefromstring($jpeg);
        $this->assertSame([40, 60, 'image/jpeg'], [$info[0], $info[1], $info['mime']]);
        $this->assertSame(0xFFFFFF, imagecolorat(imagecreatefromstring($jpeg), 20, 30));
    }

    public function testWhatIsNotAnImageIsNotConverted(): void
    {
        $this->assertNull($this->toJpeg('^XA^XZ'));
        $this->assertNull($this->toJpeg(''));
    }
}
