<?php

namespace App\Controller;

use App\Util\BreedUtil;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MainController extends AbstractController
{
    private const MAX_MULTI_BREED_QUERY_BYTES = 32768;
    private const MAX_MULTI_BREED_VALUES = 256;

    protected BreedUtil $breedUtil;

    public function __construct(BreedUtil $breedUtil)
    {
        // @codingStandardsIgnoreStart
        $endpointUrl = substr($_ENV['DOG_CEO_LAMBDA_URI'] ?? '', 0, 256);
        // @codingStandardsIgnoreEnd

        // Hint: uncomment to debug environment variables
        //echo "WARNING: Debugging environment variables.".PHP_EOL;
        //var_dump($_ENV); exit(1);

        $this->breedUtil = $breedUtil->setEndpointUrl($endpointUrl);
    }

    private function normalizeAmount(string $amount): int
    {
        if (preg_match('/\A[0-9]+\z/', $amount) !== 1) {
            return 1;
        }

        $count = filter_var(ltrim($amount, '0'), FILTER_VALIDATE_INT);

        return is_int($count) && $count > 0 ? $count : 1;
    }

    #[Route('/breeds/list/all', methods: ['GET', 'HEAD'])]
    #[Route('/api/breeds/list/all', methods: ['GET', 'HEAD'])]
    public function getAllBreeds(): ?object
    {
        return $this->breedUtil->getAllBreeds()->getResponseWithCacheHeaders();
    }

    #[Route('/breeds/list/all/random', methods: ['GET', 'HEAD'])]
    #[Route('/api/breeds/list/all/random', methods: ['GET', 'HEAD'])]
    public function getAllBreedsRandomSingle(): ?object
    {
        return $this->breedUtil->getAllBreedsRandomSingle()->getResponse();
    }

    #[Route('/breeds/list/all/random/{amount}', methods: ['GET', 'HEAD'])]
    #[Route('/api/breeds/list/all/random/{amount}', methods: ['GET', 'HEAD'])]
    public function getAllBreedsRandomMultiple(string $amount): ?object
    {
        $amount = $this->normalizeAmount($amount);

        return $this->breedUtil->getAllBreedsRandomMultiple($amount)->getResponse();
    }

    #[Route('/breeds/list', methods: ['GET', 'HEAD'])]
    #[Route('/api/breeds/list', methods: ['GET', 'HEAD'])]
    public function getAllTopLevelBreeds(): ?object
    {
        return $this->breedUtil->getAllTopLevelBreeds()->getResponseWithCacheHeaders();
    }

    #[Route('/breeds/list/random', methods: ['GET', 'HEAD'])]
    #[Route('/api/breeds/list/random', methods: ['GET', 'HEAD'])]
    public function getAllTopLevelBreedsRandomSingle(): ?object
    {
        return $this->breedUtil->getAllTopLevelBreedsRandomSingle()->getResponse();
    }

    #[Route('/breeds/list/random/{amount}', methods: ['GET', 'HEAD'])]
    #[Route('/api/breeds/list/random/{amount}', methods: ['GET', 'HEAD'])]
    public function getAllTopLevelBreedsRandomMultiple(string $amount): ?object
    {
        $amount = $this->normalizeAmount($amount);

        return $this->breedUtil->getAllTopLevelBreedsRandomMultiple($amount)->getResponse();
    }

    #[Route('/breed/{breed}/list', methods: ['GET', 'HEAD'])]
    #[Route('/api/breed/{breed}/list', methods: ['GET', 'HEAD'])]
    public function getAllSubBreeds(string $breed): ?object
    {
        return $this->breedUtil->getAllSubBreeds($breed)->getResponseWithCacheHeaders();
    }

    #[Route('/breeds/list/subbreeds', methods: ['GET', 'HEAD'])]
    #[Route('/api/breeds/list/subbreeds', methods: ['GET', 'HEAD'])]
    public function getMultipleSubBreeds(Request $request): JsonResponse
    {
        $queryString = $request->server->get('QUERY_STRING');

        try {
            $breeds = $this->parseMultipleBreedsQuery(
                is_string($queryString) ? $queryString : null
            );
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        if ($breeds === [] || in_array('', $breeds, true)) {
            return $this->badRequest(
                "Query parameter 'breeds' is required and each value must be nonempty"
            );
        }

        return $this->breedUtil->getMultipleSubBreeds($breeds)->getResponseWithCacheHeaders();
    }

    #[Route('/breed/{breed}/list/random', methods: ['GET', 'HEAD'])]
    #[Route('/api/breed/{breed}/list/random', methods: ['GET', 'HEAD'])]
    public function getAllSubBreedsRandomSingle(string $breed): ?object
    {
        return $this->breedUtil->getAllSubBreedsRandomSingle($breed)->getResponse();
    }

    #[Route('/breed/{breed}/list/random/{amount}', methods: ['GET', 'HEAD'])]
    #[Route('/api/breed/{breed}/list/random/{amount}', methods: ['GET', 'HEAD'])]
    public function getAllSubBreedsRandomMulti(string $breed, string $amount): ?object
    {
        $amount = $this->normalizeAmount($amount);

        return $this->breedUtil->getAllSubBreedsRandomMulti($breed, $amount)->getResponse();
    }

    #[Route('/breed/{breed}/images', methods: ['GET', 'HEAD'])]
    #[Route('/api/breed/{breed}/images', methods: ['GET', 'HEAD'])]
    public function getTopLevelImages(string $breed): ?object
    {
        return $this->breedUtil->getTopLevelImages($breed)->getResponseWithCacheHeaders();
    }

    #[Route('/breed/{breed}/images/random', methods: ['GET', 'HEAD'])]
    #[Route('/api/breed/{breed}/images/random', methods: ['GET', 'HEAD'])]
    public function getRandomTopLevelImage(string $breed): ?object
    {
        return $this->breedUtil->getRandomTopLevelImage($breed)->getResponse();
    }

    #[Route('/breed/corgi/pembroke/images/random', methods: ['GET', 'HEAD'], priority: 10)]
    public function getRandomCorgiPembrokeImage(): ?object
    {
        return $this->breedUtil->getRandomTopLevelImage('pembroke')->getResponse();
    }

    #[Route('/breed/{breed}/images/random/{amount}', methods: ['GET', 'HEAD'])]
    #[Route('/api/breed/{breed}/images/random/{amount}', methods: ['GET', 'HEAD'])]
    public function getRandomTopLevelImages(string $breed, string $amount): ?object
    {
        $amount = $this->normalizeAmount($amount);

        return $this->breedUtil->getRandomTopLevelImages($breed, $amount)->getResponse();
    }

    #[Route('/breed/{breed1}/{breed2}/images', methods: ['GET', 'HEAD'])]
    #[Route('/api/breed/{breed1}/{breed2}/images', methods: ['GET', 'HEAD'])]
    public function getSubLevelImages(string $breed1, string $breed2): ?object
    {
        return $this->breedUtil->getSubLevelImages($breed1, $breed2)->getResponseWithCacheHeaders();
    }

    #[Route('/breed/{breed1}/{breed2}/images/random', methods: ['GET', 'HEAD'])]
    #[Route('/api/breed/{breed1}/{breed2}/images/random', methods: ['GET', 'HEAD'])]
    public function getRandomSubLevelImage(string $breed1, string $breed2): ?object
    {
        return $this->breedUtil->getRandomSubLevelImage($breed1, $breed2)->getResponse();
    }

    #[Route('/breed/{breed1}/{breed2}/images/random/{amount}', methods: ['GET', 'HEAD'])]
    #[Route('/api/breed/{breed1}/{breed2}/images/random/{amount}', methods: ['GET', 'HEAD'])]
    public function getRandomSubLevelImages(string $breed1, string $breed2, string $amount): ?object
    {
        $amount = $this->normalizeAmount($amount);

        return $this->breedUtil->getRandomSubLevelImages($breed1, $breed2, $amount)->getResponse();
    }

    #[Route('/breeds/image/random', methods: ['GET', 'HEAD'])]
    #[Route('/api/breeds/image/random', methods: ['GET', 'HEAD'])]
    public function getRandomImage(): ?object
    {
        return $this->breedUtil->getRandomImage()->getResponse();
    }

    #[Route('/breeds/image/random/{amount}', methods: ['GET', 'HEAD'])]
    #[Route('/api/breeds/image/random/{amount}', methods: ['GET', 'HEAD'])]
    public function getRandomImages(string $amount): ?object
    {
        $amount = $this->normalizeAmount($amount);

        return $this->breedUtil->getRandomImages($amount)->getResponse();
    }

    #[Route('/breed/{breed}', methods: ['GET', 'HEAD'])]
    #[Route('/api/breed/{breed}', methods: ['GET', 'HEAD'])]
    public function mainText(string $breed): ?object
    {
        return $this->breedUtil->mainText($breed)->getResponseWithCacheHeaders();
    }

    #[Route('/breed/{breed1}/{breed2}', methods: ['GET', 'HEAD'])]
    #[Route('/api/breed/{breed1}/{breed2}', methods: ['GET', 'HEAD'])]
    public function subText(string $breed1, string $breed2): ?object
    {
        return $this->breedUtil->subText($breed1, $breed2)->getResponseWithCacheHeaders();
    }

    /**
     * Reads repeated breeds values from a URL-encoded query string.
     *
     * @return list<string>
     */
    private function parseMultipleBreedsQuery(?string $query): array
    {
        if (strlen($query ?? '') > self::MAX_MULTI_BREED_QUERY_BYTES) {
            throw new \InvalidArgumentException('The query string exceeds the 32768-byte limit');
        }

        $breeds = [];
        foreach (explode('&', $query ?? '') as $parameter) {
            [$key, $value] = array_pad(explode('=', $parameter, 2), 2, '');
            if (urldecode($key) !== 'breeds') {
                continue;
            }
            if (count($breeds) === self::MAX_MULTI_BREED_VALUES) {
                throw new \InvalidArgumentException('A maximum of 256 breed values may be requested');
            }

            $breeds[] = urldecode($value);
        }

        return $breeds;
    }

    private function badRequest(string $message): JsonResponse
    {
        $response = new JsonResponse([
            'status'  => 'error',
            'message' => $message,
            'code'    => Response::HTTP_BAD_REQUEST,
        ], Response::HTTP_BAD_REQUEST);
        $response->headers->set('Access-Control-Allow-Origin', '*');
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
