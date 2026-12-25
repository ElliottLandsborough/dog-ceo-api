<?php

// tests/Routing/RoutesTest.php

namespace App\Tests\Routing;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\RouterInterface;

class RoutesTest extends KernelTestCase
{
    private RouterInterface $router;

    public function setUp(): void
    {
        self::bootKernel();
        $this->router = static::getContainer()->get('router');
    }

    /**
     * The breed info routes (/breed/{breed} and /breed/{breed1}/{breed2}) were
     * removed: no breed ever had an info file. These paths now match no route,
     * so they get the standard "Not found" 404 from the exception listener.
     */
    public function testBreedInfoPathsMatchNoRoute(): void
    {
        foreach ([
            '/breed/hound',
            '/api/breed/hound',
            '/breed/hound/afghan',
            '/api/breed/hound/afghan',
            '/breed/hound/random',
        ] as $path) {
            try {
                $match = $this->router->match($path);
                $this->fail("$path should match no route, matched {$match['_route']}");
            } catch (ResourceNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testNeighbouringBreedRoutesStillMatch(): void
    {
        $expected = [
            '/breed/hound/list'                   => 'getAllSubBreeds',
            '/breed/hound/images'                 => 'getTopLevelImages',
            '/breed/hound/images/random'          => 'getRandomTopLevelImage',
            '/breed/hound/afghan/images'          => 'getSubLevelImages',
            '/breed/hound/afghan/images/random'   => 'getRandomSubLevelImage',
            '/api/breed/hound/afghan/images'      => 'getSubLevelImages',
            '/breed/corgi/pembroke/images/random' => 'getRandomCorgiPembrokeImage',
        ];
        foreach ($expected as $path => $method) {
            $match = $this->router->match($path);
            $this->assertStringEndsWith("::$method", $match['_controller'], $path);
        }
    }
}
