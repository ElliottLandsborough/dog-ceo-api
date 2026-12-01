<?php

// tests/Util/MainController.php

namespace App\Tests\Controller;

use App\Controller\MainController;
use App\Util\BreedUtil;
use App\Util\MockApi;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\HttpFoundation\Request;

// todo: assert error codes
// todo: get all strings etc from mock api and breedutil
class MainControllerTest extends WebTestCase
{
    protected BreedUtil $util;
    protected MainController $controller;

    public function setUp(): void
    {
        $this->util = new BreedUtil(new MockApi(), new FilesystemAdapter());
        $this->util->clearCache();

        $this->controller = new MainController($this->util);
    }

    public function testGetAllBreedsJson(): void
    {
        $r = $this->controller->getAllBreeds();
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $this->assertEquals('{"status":"success","message":{"affenpinscher":[],"bullterrier":["staffordshire"]}}', $r->getContent());
    }

    public function testGetAllBreedsRandomSingle(): void
    {
        $r = $this->controller->getAllBreedsRandomSingle();
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertCount(1, (array) $message);
    }

    public function testGetAllBreedsRandomMultiple(): void
    {
        // 1 will return 1
        $n = 1;
        $r = $this->controller->getAllBreedsRandomMultiple((string) $n);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertCount($n, (array) $message);

        // 2 will return 2
        $n = 2;
        $r = $this->controller->getAllBreedsRandomMultiple((string) $n);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertCount($n, (array) $message);

        // 3 will return all which is 2
        $n = (string) 3;
        $r = $this->controller->getAllBreedsRandomMultiple($n);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertCount(2, (array) $message);

        // Invalid counts default to 1.
        $n = (string) -1;
        $r = $this->controller->getAllBreedsRandomMultiple($n);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertCount(1, (array) $message);

        // (string) will return 1
        $n = '$$';
        $r = $this->controller->getAllBreedsRandomMultiple($n);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertCount(1, (array) $message);
    }

    public function testGetAllTopLevelBreeds(): void
    {
        $r = $this->controller->getAllTopLevelBreeds();
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals(['affenpinscher', 'bullterrier'], $message);
    }

    public function testGetAllTopLevelBreedsRandomSingle(): void
    {
        $r = $this->controller->getAllTopLevelBreedsRandomSingle();
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertContains($message, ['affenpinscher', 'bullterrier']);
    }

    public function testGetAllTopLevelBreedsRandomMultiple(): void
    {
        $r = $this->controller->getAllTopLevelBreedsRandomMultiple((string) 2);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEqualsCanonicalizing(['affenpinscher', 'bullterrier'], $message);

        $r = $this->controller->getAllTopLevelBreedsRandomMultiple((string) -1);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertCount(1, $message);

        $r = $this->controller->getAllTopLevelBreedsRandomMultiple((string) 9999);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEqualsCanonicalizing(['affenpinscher', 'bullterrier'], $message);

        $r = $this->controller->getAllTopLevelBreedsRandomMultiple('$$');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertContains($message[0], ['affenpinscher', 'bullterrier']);
    }

    public function testGetAllSubBreeds(): void
    {
        $r = $this->controller->getAllSubBreeds('affenpinscher');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertCount(0, (array) $message);

        $r = $this->controller->getAllSubBreeds('bullterrier');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals(['staffordshire'], (array) $message);

        $r = $this->controller->getAllSubBreeds('BAD');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (main breed does not exist)', $message);
    }

    public function testGetMultipleSubBreeds(): void
    {
        $request = Request::create(
            '/breeds/list/subbreeds?breeds=BULLTERRIER&breeds=affenpinscher'
        );
        $response = $this->controller->getMultipleSubBreeds($request);

        $this->assertEquals(200, $response->getStatusCode());
        $body = json_decode($response->getContent());
        $this->assertEquals('success', $body->status);
        $this->assertEquals([
            'bullterrier'   => ['staffordshire'],
            'affenpinscher' => [],
        ], (array) $body->message);
    }

    public function testGetMultipleSubBreedsRejectsInvalidBreeds(): void
    {
        $invalidBreeds = [
            ['NOTADOG', 'notadog'],
            ['bad-name', 'badname'],
            ['hound123', 'hound'],
            [str_repeat('a', 65), str_repeat('a', 50)],
            ['💥', ''],
            ["\0CONTROL", 'control'],
        ];

        foreach ($invalidBreeds as [$breed, $expectedInvalidBreed]) {
            $request = Request::create(
                '/breeds/list/subbreeds?breeds='.rawurlencode($breed)
            );
            $response = $this->controller->getMultipleSubBreeds($request);

            $this->assertEquals(404, $response->getStatusCode());
            $body = json_decode($response->getContent());
            $this->assertEquals('error', $body->status);
            $this->assertEquals(
                'Breed not found (main breed does not exist or is invalid)',
                $body->message
            );
            $this->assertEquals($expectedInvalidBreed, $body->invalid_breed);
            $this->assertMatchesRegularExpression('/\A[a-z]{0,50}\z/', $body->invalid_breed);
        }
    }

    public function testGetMultipleSubBreedsRejectsMissingOrEmptyBreeds(): void
    {
        foreach ([
            '/breeds/list/subbreeds',
            '/breeds/list/subbreeds?breeds=',
            '/breeds/list/subbreeds?breeds=&breeds=bullterrier',
            '/breeds/list/subbreeds?BREEDS=bullterrier',
        ] as $uri) {
            $response = $this->controller->getMultipleSubBreeds(Request::create($uri));

            $this->assertEquals(400, $response->getStatusCode());
            $body = json_decode($response->getContent());
            $this->assertEquals('error', $body->status);
            $this->assertObjectNotHasProperty('invalid_breed', $body);
        }
    }

    public function testGetMultipleSubBreedsEnforcesQueryLimits(): void
    {
        $tooManyBreeds = str_repeat('breeds=bullterrier&', 256).'breeds=bullterrier';
        $tooLongQuery = 'breeds=bullterrier&x='.str_repeat('x', 32768);

        foreach ([$tooManyBreeds, $tooLongQuery] as $query) {
            $response = $this->controller->getMultipleSubBreeds(
                Request::create('/breeds/list/subbreeds?'.$query)
            );

            $this->assertEquals(400, $response->getStatusCode());
            $this->assertEquals('error', json_decode($response->getContent())->status);
        }
    }

    public function testGetMultipleSubBreedsAcceptsQueryLimits(): void
    {
        $atValueLimit = implode('&', array_fill(0, 256, 'breeds=bullterrier'));
        $lengthPrefix = 'breeds=bullterrier&x=';
        $atByteLimit = $lengthPrefix.str_repeat('x', 32768 - strlen($lengthPrefix));

        foreach ([$atValueLimit, $atByteLimit] as $query) {
            $response = $this->controller->getMultipleSubBreeds(
                Request::create('/breeds/list/subbreeds?'.$query)
            );

            $this->assertEquals(200, $response->getStatusCode());
            $this->assertEquals('success', json_decode($response->getContent())->status);
        }
    }

    public function testGetAllSubBreedsRandomSingle(): void
    {
        $r = $this->controller->getAllSubBreedsRandomSingle('bullterrier');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals('staffordshire', $message);

        $r = $this->controller->getAllSubBreedsRandomSingle('BAD');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (main breed does not exist)', $message);

        $r = $this->controller->getAllSubBreedsRandomSingle('affenpinscher');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (no sub breeds exist for this main breed)', $message);
    }

    public function testGetAllSubBreedsRandomMulti(): void
    {
        $r = $this->controller->getAllSubBreedsRandomMulti('bullterrier', (string) 2);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals(['staffordshire'], $message);

        $this->setUp();
        $r = $this->controller->getAllSubBreedsRandomMulti('bullterrier', (string) 1);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals(['staffordshire'], $message);

        $this->setUp();
        $r = $this->controller->getAllSubBreedsRandomMulti('bullterrier', (string) 9999);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals(['staffordshire'], $message);

        $this->setUp();
        $r = $this->controller->getAllSubBreedsRandomMulti('bullterrier', (string) -1);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals(['staffordshire'], $message);

        $this->setUp();
        $r = $this->controller->getAllSubBreedsRandomMulti('bad', (string) 1);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (main breed does not exist)', $message);

        $this->setUp();
        $r = $this->controller->getAllSubBreedsRandomMulti('DOESNOTEXIST', (string) 1);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (main breed does not exist)', $message);

        $this->setUp();
        $r = $this->controller->getAllSubBreedsRandomMulti('affenpinscher', (string) -1);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (no sub breeds exist for this main breed)', $message);
    }

    public function testGetTopLevelImages(): void
    {
        $r = $this->controller->getTopLevelImages('affenpinscher');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals(['https://images.dog.ceo/breeds/affenpinscher/image.jpg'], $message);

        $r = $this->controller->getTopLevelImages('DOESNOTEXIST');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (main breed does not exist)', $message);

        $r = $this->controller->getTopLevelImages('bad');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (main breed does not exist)', $message);
    }

    public function testGetRandomTopLevelImage(): void
    {
        $r = $this->controller->getRandomTopLevelImage('affenpinscher');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals('https://images.dog.ceo/breeds/affenpinscher/image.jpg', $message);

        $r = $this->controller->getRandomTopLevelImage('DOESNOTEXIST');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (main breed does not exist)', $message);

        $r = $this->controller->getRandomTopLevelImage('bad');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (main breed does not exist)', $message);
    }

    public function testGetRandomTopLevelImages(): void
    {
        $r = $this->controller->getRandomTopLevelImages('affenpinscher', (string) 3);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals(['https://images.dog.ceo/breeds/affenpinscher/image.jpg'], $message);

        $r = $this->controller->getRandomTopLevelImages('affenpinscher', (string) 999);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals(['https://images.dog.ceo/breeds/affenpinscher/image.jpg'], $message);

        $r = $this->controller->getRandomTopLevelImages('affenpinscher', (string) -1);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals(['https://images.dog.ceo/breeds/affenpinscher/image.jpg'], $message);

        $r = $this->controller->getRandomTopLevelImages('affenpinscher', 'bad');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals(['https://images.dog.ceo/breeds/affenpinscher/image.jpg'], $message);

        $r = $this->controller->getRandomTopLevelImages('DOESNOTEXIST', (string) 3);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (main breed does not exist)', $message);

        $r = $this->controller->getRandomTopLevelImages('bad', (string) 3);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (main breed does not exist)', $message);
    }

    public function testGetRandomSubLevelImage(): void
    {
        $r = $this->controller->getRandomSubLevelImage('bullterrier', 'staffordshire');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals('https://images.dog.ceo/breeds/bullterrier-staffordshire/image.jpg', $message);

        $r = $this->controller->getRandomSubLevelImage('bullterrier', 'DOESNOTEXIST');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (sub breed does not exist)', $message);

        $r = $this->controller->getRandomSubLevelImage('bad', 'bad');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (main breed does not exist)', $message);
    }

    public function testGetRandomSubLevelImages(): void
    {
        $r = $this->controller->getRandomSubLevelImages('bullterrier', 'staffordshire', (string) 1);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals(['https://images.dog.ceo/breeds/bullterrier-staffordshire/image.jpg'], $message);

        $r = $this->controller->getRandomSubLevelImages('bullterrier', 'staffordshire', (string) 2);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals(['https://images.dog.ceo/breeds/bullterrier-staffordshire/image.jpg'], $message);

        $r = $this->controller->getRandomSubLevelImages('bullterrier', 'staffordshire', (string) 999);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals(['https://images.dog.ceo/breeds/bullterrier-staffordshire/image.jpg'], $message);

        $r = $this->controller->getRandomSubLevelImages('bullterrier', 'staffordshire', 'bad');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals(['https://images.dog.ceo/breeds/bullterrier-staffordshire/image.jpg'], $message);

        $r = $this->controller->getRandomSubLevelImages('bullterrier', 'DOESNOTEXIST', (string) 3);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (sub breed does not exist)', $message);

        $r = $this->controller->getRandomSubLevelImages('bad', 'bad', (string) 3);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (main breed does not exist)', $message);
    }

    public function testGetRandomImage(): void
    {
        $r = $this->controller->getRandomImage();
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertContains(
            $message,
            [
                'https://images.dog.ceo/breeds/bullterrier-staffordshire/image.jpg',
                'https://images.dog.ceo/breeds/affenpinscher/image.jpg',
            ]
        );
    }

    public function testGetRandomImages(): void
    {
        $r = $this->controller->getRandomImages((string) 5);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertCount(2, $message);
        $this->assertCount(count(array_unique($message)), $message);

        $r = $this->controller->getRandomImages((string) -1);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertCount(1, $message);

        $r = $this->controller->getRandomImages((string) 99999);
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertCount(2, $message);

        $r = $this->controller->getRandomImages('bad');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertCount(1, $message);

        $r = $this->controller->getRandomImages('+5');
        $message = json_decode($r->getContent())->message;
        $this->assertCount(1, $message);

        $r = $this->controller->getRandomImages('0');
        $message = json_decode($r->getContent())->message;
        $this->assertCount(1, $message);

        $r = $this->controller->getRandomImages('0002');
        $message = json_decode($r->getContent())->message;
        $this->assertCount(2, $message);

        $r = $this->controller->getRandomImages('999999999999999999999999999999999999');
        $message = json_decode($r->getContent())->message;
        $this->assertCount(1, $message);
    }

    public function testmainText(): void
    {
        $r = $this->controller->mainText('affenpinscher');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = (object) $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals('Affenpinscher', $message->name);
        $this->assertEquals('Info text.', $message->info);

        $r = $this->controller->mainText('DOESNOTEXIST');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (main breed does not exist)', $message);
    }

    public function testSubText(): void
    {
        $r = $this->controller->subText('bullterrier', 'staffordshire');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = (object) $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals('Staffordshire Bullterrier', $message->name);
        $this->assertEquals('Info text.', $message->info);

        $r = $this->controller->subText('bullterrier', 'DOESNOTEXIST');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (sub breed does not exist)', $message);

        $r = $this->controller->subText('DOESNOTEXIST', 'DOESNOTEXIST');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (main breed does not exist)', $message);
    }

    public function testGetSubLevelImages(): void
    {
        $r = $this->controller->getSubLevelImages('bullterrier', 'staffordshire');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('success', $status);
        $this->assertEquals(['https://images.dog.ceo/breeds/bullterrier-staffordshire/image.jpg'], $message);

        $r = $this->controller->getSubLevelImages('bullterrier', 'DOESNOTEXIST');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (sub breed does not exist)', $message);

        $r = $this->controller->getSubLevelImages('DOESNOTEXIST', 'DOESNOTEXIST');
        $this->assertInstanceOf('Symfony\Component\HttpFoundation\JsonResponse', $r);
        $json = $r->getContent();
        $object = json_decode($json);
        $message = $object->message;
        $status = $object->status;
        $this->assertEquals('error', $status);
        $this->assertEquals('Breed not found (main breed does not exist)', $message);
    }

    public function testBreedNamesAreCaseInsensitiveAndRejectNonLetters(): void
    {
        $response = $this->controller->getTopLevelImages('AFFENPINSCHER');
        $this->assertSame('success', json_decode($response->getContent())->status);

        $response = $this->controller->getSubLevelImages('BULLTERRIER', 'STAFFORDSHIRE');
        $this->assertSame('success', json_decode($response->getContent())->status);

        $response = $this->controller->getTopLevelImages('affen-pinscher');
        $content = json_decode($response->getContent());
        $this->assertSame('error', $content->status);
        $this->assertSame('Breed not found (main breed does not exist)', $content->message);
    }

    public function testCorgiPembrokeCompatibilityRouteUsesMainBreedImageResponse(): void
    {
        $response = $this->controller->getRandomCorgiPembrokeImage();
        $content = json_decode($response->getContent());

        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame('error', $content->status);
        $this->assertSame('Breed not found (main breed does not exist)', $content->message);
    }
}
