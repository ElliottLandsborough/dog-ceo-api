<?php

// src/Util/BreedUtil.php

namespace App\Util;

use lastguest\Murmur;
use Psr\Http\Client\ClientInterface;
use stdClass;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Cache\ItemInterface;

class BreedUtil
{
    private const MAX_INVALID_BREED_DISPLAY_LENGTH = 50;
    private const MULTI_BREED_NOT_FOUND_MESSAGE =
        'Breed not found (main breed does not exist or is invalid)';

    // empty vars
    protected FilesystemAdapter $cache;
    protected ClientInterface $client;
    protected Response|JsonResponse|stdClass $response;
    protected int $responseCode;

    // default vars
    protected string $endpointUrl = '';
    protected int $cacheSeconds = 2 * 24 * 60 * 60; // 2 weeks in seconds

    // error messages
    protected string $mainHasNoSubBreeds = 'Breed not found (no sub breeds exist for this main breed)';
    protected string $mainBreedNotFound = 'Breed not found (main breed does not exist)';
    protected string $subBreedNotFound = 'Breed not found (sub breed does not exist)';
    protected string $breedFileNotFound = 'Breed not found (No info file for this breed exists)';

    /**
     * Constructor.
     */
    public function __construct(ClientInterface $client, FilesystemAdapter $cache)
    {
        $this->client = $client;
        $this->cache = $cache;

        // uncomment to emulate unit test behaviour:
        //$this->disableCache();
        //$this->client = new \App\Util\MockApi;
    }

    /**
     * Set the url to the lambda endpoint
     * e.g http://dog-api.lambda.aws.com/dev/.
     *
     * @param string $url
     *
     * @return BreedUtil $this
     */
    public function setEndpointUrl(string $url): ?self
    {
        $this->endpointUrl = $url;

        return $this;
    }

    public function getEndpointUrl(): string
    {
        return $this->endpointUrl;
    }

    /**
     * Clear the entire cache, used in unit tests.
     *
     * @return BreedUtil $this
     */
    public function clearCache()
    {
        $this->cache->clear();

        return $this;
    }

    /**
     * Get a url, query the cache first, run guzzle if no hit.
     *
     * @param string  $url     Full url to be got with guzzle
     * @param int|int $seconds How many seconds to cache the response for
     *
     * @return object Either the json_decoded response or an object containing the error message
     */
    private function cacheAndReturn(string $url = '', int $seconds = 3600): ?object
    {
        $self = $this;

        // Hint: uncomment to bypass the cache
        //echo "WARNING: Cache is disabled, this is only for debugging purposes.".PHP_EOL;
        //return $self->getWithGuzzle($url);
        // or to check the full url
        //echo $url.PHP_EOL; exit;

        // The callable will only be executed on a cache miss.
        $value = $this->cache->get(Murmur::hash3($url), function (ItemInterface $item) use ($self, $url, $seconds) {
            $item->expiresAfter($seconds);

            return $self->getWithGuzzle($url);
        });

        // set 200 here, request was successful
        $this->responseCode = Response::HTTP_OK;

        return $value;
    }

    /**
     * Get a url using guzzle.
     *
     * @param string $url
     *
     * @return object Either the json_decoded response or an object containing the error message
     */
    private function getWithGuzzle(string $url): ?object
    {
        try {
            $request = new \GuzzleHttp\Psr7\Request('GET', $url);
            $res = $this->client->sendRequest($request);

            return json_decode($res->getBody()->getContents());
        } catch (\GuzzleHttp\Exception\ClientException $e) {
            return (object) [
                'status'  => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * List all breed names including sub breeds.
     *
     * @return BreedUtil $this
     */
    public function getAllBreeds(): ?self
    {
        $suffix = 'breeds/list/all';

        $url = $this->endpointUrl.$suffix;

        // Hint: uncomment to debug full url
        //echo "WARNING: Debugging full url.".PHP_EOL;
        //echo $url; exit(1);

        $this->response = $this->cacheAndReturn($url, $this->cacheSeconds);

        return $this;
    }

    /**
     * Get random breed including any sub breeds.
     *
     * @return BreedUtil $this
     */
    public function getAllBreedsRandomSingle(): ?self
    {
        $this->response->message = $this->randomItemFromAssociativeArray(
            (array) $this->getAllBreeds()->arrayResponse()->message
        );

        return $this;
    }

    /**
     * Get multiple random breeds including any sub breeds.
     *
     * @param int|int $amount How many breeds to return
     *
     * @return BreedUtil $this
     */
    public function getAllBreedsRandomMultiple(int $amount): ?self
    {
        $this->response->message = $this->randomItemsFromArray(
            (array) $this->getAllBreeds()->arrayResponse()->message,
            $amount,
            true
        );

        return $this;
    }

    /**
     * List all main breed names.
     *
     * @return BreedUtil $this
     */
    public function getAllTopLevelBreeds(): ?self
    {
        $suffix = 'breeds/list';

        $url = $this->endpointUrl.$suffix;

        $this->response = $this->cacheAndReturn($url, $this->cacheSeconds);

        return $this;
    }

    /**
     * Get single random main breed.
     *
     * @return BreedUtil $this
     */
    public function getAllTopLevelBreedsRandomSingle(): ?self
    {
        $this->response->message = $this->randomItemFromArray(
            (array) $this->getAllTopLevelBreeds()->arrayResponse()->message
        );

        return $this;
    }

    /**
     * Get multiple random main breeds.
     *
     * @param int|int $amount How many breeds to return
     *
     * @return BreedUtil $this
     */
    public function getAllTopLevelBreedsRandomMultiple(int $amount): ?self
    {
        $this->response->message = $this->randomItemsFromArray(
            (array) $this->getAllTopLevelBreeds()->arrayResponse()->message,
            $amount
        );

        return $this;
    }

    /**
     * List sub breeds of a main breed.
     *
     * @param string $breed The main breed
     *
     * @return BreedUtil $this
     */
    public function getAllSubBreeds(string $breed): ?self
    {
        $breed = strtolower($breed);
        if ($this->mainBreedExists($breed)) {
            $suffix = "breed/$breed/list";

            $url = $this->endpointUrl.$suffix;

            $this->response = $this->cacheAndReturn($url, $this->cacheSeconds);

            return $this;
        }
        $this->setNotFoundResponse($this->mainBreedNotFound);

        return $this;
    }

    /**
     * List sub-breeds for multiple main breeds.
     *
     * @param list<string> $breeds The main breeds
     *
     * @return BreedUtil $this
     */
    public function getMultipleSubBreeds(array $breeds): ?self
    {
        $allBreedsResponse = $this->getAllBreeds()->arrayResponse();
        if ($allBreedsResponse->status !== 'success') {
            return $this;
        }

        $allBreeds = (array) $allBreedsResponse->message;
        $subBreedsByBreed = [];
        foreach ($breeds as $breed) {
            $normalizedBreed = strtolower($breed);
            if (
                strlen($normalizedBreed) > 64
                || preg_match('/\A[a-z]+\z/', $normalizedBreed) !== 1
                || !array_key_exists($normalizedBreed, $allBreeds)
            ) {
                $this->responseCode = Response::HTTP_NOT_FOUND;
                $this->response = (object) [
                    'status'        => 'error',
                    'message'       => self::MULTI_BREED_NOT_FOUND_MESSAGE,
                    'code'          => $this->responseCode,
                    'invalid_breed' => $this->sanitizeInvalidBreed($breed),
                ];

                return $this;
            }

            $subBreedsByBreed[$normalizedBreed] = (array) $allBreeds[$normalizedBreed];
        }

        $this->response = (object) [
            'message' => (object) $subBreedsByBreed,
            'status'  => 'success',
        ];
        $this->responseCode = Response::HTTP_OK;

        return $this;
    }

    private function sanitizeInvalidBreed(string $breed): string
    {
        $sanitized = '';
        foreach (str_split(strtolower($breed)) as $character) {
            if ($character >= 'a' && $character <= 'z') {
                $sanitized .= $character;
                if (strlen($sanitized) === self::MAX_INVALID_BREED_DISPLAY_LENGTH) {
                    break;
                }
            }
        }

        return $sanitized;
    }

    public function getAllSubBreedsRandomSingle(string $breed): ?object
    {
        $message = (array) $this->getAllSubBreeds($breed)->arrayResponse()->message;

        if (count($message)) {
            $this->response->message = $this->randomItemFromArray($message);

            return $this;
        }
        $this->setNotFoundResponse($this->mainHasNoSubBreeds);

        return $this;
    }

    public function getAllSubBreedsRandomMulti(string $breed, int $amount): ?object
    {
        $response = $this->getAllSubBreeds($breed)->arrayResponse();

        if ($response->status === 'error') {
            return $this;
        }

        $message = (array) $response->message;

        if (count($message)) {
            $this->response->message = $this->randomItemsFromArray($message, $amount);

            return $this;
        }
        $this->setNotFoundResponse($this->mainHasNoSubBreeds);

        return $this;
    }

    /**
     * Get all main breed images.
     *
     * @param string $breed The main breed
     *
     * @return BreedUtil $this
     */
    public function getTopLevelImages(string $breed): ?self
    {
        $breed = strtolower($breed);
        if ($this->mainBreedExists($breed)) {
            $suffix = "breed/$breed/images";

            $url = $this->endpointUrl.$suffix;

            $this->response = $this->cacheAndReturn($url, $this->cacheSeconds);

            return $this;
        }
        $this->setNotFoundResponse($this->mainBreedNotFound);

        return $this;
    }

    /**
     * Get random image from a breed (and all its sub-breeds).
     *
     * @param string $breed The main breed
     *
     * @return BreedUtil $this
     */
    public function getRandomTopLevelImage(string $breed): ?self
    {
        $images = $this->getTopLevelImages($breed)->arrayResponse()->message;

        if ($this->response->status === 'success') {
            $this->response->message = $this->randomItemFromArray($images);
        }

        return $this;
    }

    /**
     * Get multiple random images from a breed (and all its sub-breeds).
     *
     * @param string  $breed  The main breed
     * @param int|int $amount How many images to return
     *
     * @return BreedUtil $this
     */
    public function getRandomTopLevelImages(string $breed, int $amount): ?self
    {
        $images = $this->getTopLevelImages($breed)->arrayResponse()->message;

        if ($this->response->status === 'success') {
            $images = array_values(array_unique((array) $images));
            $this->response->message = $this->randomItemsFromArray($images, min($amount, 1000));
        }

        return $this;
    }

    /**
     * Get all images from a sub breed.
     *
     * @param string $breed1 The main breed
     * @param string $breed2 The sub breed
     *
     * @return BreedUtil $this
     */
    public function getSubLevelImages(string $breed1, string $breed2): ?self
    {
        $breed1 = strtolower($breed1);
        $breed2 = strtolower($breed2);
        if ($this->mainBreedExists($breed1)) {
            if ($this->subBreedExists($breed1, $breed2)) {
                $suffix = "breed/$breed1/$breed2/images";

                $url = $this->endpointUrl.$suffix;

                $this->response = $this->cacheAndReturn($url, $this->cacheSeconds);

                return $this;
            }
            $this->setNotFoundResponse($this->subBreedNotFound);

            return $this;
        }
        $this->setNotFoundResponse($this->mainBreedNotFound);

        return $this;
    }

    /**
     * Get random image from a sub breed.
     *
     * @param string $breed1 The main breed
     * @param string $breed2 The sub breed
     *
     * @return BreedUtil $this
     */
    public function getRandomSubLevelImage(string $breed1, string $breed2): ?self
    {
        $images = $this->getSubLevelImages($breed1, $breed2)->arrayResponse()->message;

        if ($this->response->status === 'success') {
            $this->response->message = $this->randomItemFromArray($images);
        }

        return $this;
    }

    /**
     * Get multiple random images from a sub breed.
     *
     * @param string  $breed1 The main breed
     * @param string  $breed2 The sub breed
     * @param int|int $amount How many images to return
     *
     * @return BreedUtil $this
     */
    public function getRandomSubLevelImages(string $breed1, string $breed2, int $amount): ?self
    {
        $images = $this->getSubLevelImages($breed1, $breed2)->arrayResponse()->message;

        if ($this->response->status === 'success') {
            $images = array_values(array_unique((array) $images));
            $this->response->message = $this->randomItemsFromArray($images, min($amount, 1000));
        }

        return $this;
    }

    /**
     * Random image from any breed.
     *
     * @return BreedUtil $this
     */
    public function getRandomImage(): ?self
    {
        $breedResponse = $this->getAllTopLevelBreeds()->arrayResponse();
        if ($breedResponse->status !== 'success') {
            return $this;
        }

        $breeds = (array) $breedResponse->message;
        $randomBreed = $this->randomItemFromArray($breeds);
        if ($randomBreed === null) {
            $this->setNotFoundResponse($this->mainBreedNotFound);

            return $this;
        }

        $images = $this->getTopLevelImages($randomBreed)->arrayResponse()->message;

        if ($this->response->status === 'success') {
            $this->response->message = $this->randomItemFromArray($images);
        }

        return $this;
    }

    /**
     * Get multiple unique random images, selecting a main breed uniformly first.
     *
     * @param int|int $amount How many images to return
     *
     * @return BreedUtil $this
     */
    public function getRandomImages(int $amount): ?self
    {
        $amount = max(1, min($amount, 1000));
        $breedResponse = $this->getAllTopLevelBreeds()->arrayResponse();
        if ($breedResponse->status !== 'success') {
            return $this;
        }

        $availableBreeds = array_fill_keys((array) $breedResponse->message, true);
        $imagePools = [];
        $selectedImages = [];
        $randomImages = [];
        while (count($randomImages) < $amount && $availableBreeds !== []) {
            $breed = $this->randomItemFromArray(array_keys($availableBreeds));

            if (!isset($imagePools[$breed])) {
                $imageResponse = $this->getTopLevelImages($breed)->arrayResponse();
                if ($imageResponse->status !== 'success') {
                    return $this;
                }

                $imagePools[$breed] = array_values(array_filter(
                    array_unique((array) $imageResponse->message),
                    static fn ($image): bool => !isset($selectedImages[$image])
                ));
            }

            if ($imagePools[$breed] === []) {
                unset($availableBreeds[$breed]);
                continue;
            }

            $image = $this->randomItemFromArray($imagePools[$breed]);
            $randomImages[] = $image;
            $selectedImages[$image] = true;

            foreach ($imagePools as $poolBreed => $pool) {
                $imagePools[$poolBreed] = array_values(array_diff($pool, [$image]));
                if ($imagePools[$poolBreed] === []) {
                    unset($imagePools[$poolBreed]);
                    unset($availableBreeds[$poolBreed]);
                }
            }
        }

        $this->response->message = $randomImages;

        return $this;
    }

    /**
     * Get a single random item from a non associative array.
     *
     * @param array $array
     *
     * @return string Whatever item gets picked
     */
    private function randomItemFromArray(array $array): ?string
    {
        if ($array === []) {
            return null;
        }

        return $array[array_rand($array)];
    }

    /**
     * Get a single random item from an associative array.
     *
     * @param array $array The array to select the item from
     *
     * @return array Key/value
     */
    private function randomItemFromAssociativeArray(array $array): ?array
    {
        $key = array_rand($array);
        $value = $array[$key];

        return [$key => $value];
    }

    /**
     * Get multiple random items from the array.
     *
     * @param array     $array      The array to select the items from
     * @param int       $amount     The amount of items to return
     * @param bool|bool $retainKeys If set to true keys will be returned as well
     *
     * @return array
     */
    private function randomItemsFromArray(array $array, int $amount, bool $retainKeys = false): ?array
    {
        if ($amount < 1) {
            $amount = 1;
        }

        $total = count($array);
        if ($total === 0) {
            return [];
        }

        $randomKeys = array_keys($array);
        shuffle($randomKeys);
        $randomKeys = array_slice($randomKeys, 0, min($amount, $total));

        if ($retainKeys === true) {
            $values = [];
            foreach ($randomKeys as $key) {
                $values[$key] = $array[$key];
            }

            return $values;
        }

        $values = [];
        foreach ($randomKeys as $key) {
            $values[] = $array[$key];
        }

        return $values;
    }

    /**
     * Check if the main breed exists.
     *
     * @param string $breed The main breed
     *
     * @return bool
     */
    private function mainBreedExists(string $breed): ?bool
    {
        if (preg_match('/\A[a-z]+\z/', $breed) !== 1) {
            return false;
        }

        return in_array($breed, $this->getAllTopLevelBreeds()->arrayResponse()->message, true);
    }

    /**
     * Check if the sub breed exists.
     *
     * @param string $breed1 The main breed
     * @param string $breed2 The sub breed
     *
     * @return bool
     */
    private function subBreedExists(string $breed1, string $breed2): ?bool
    {
        if (preg_match('/\A[a-z]+\z/', $breed2) !== 1) {
            return false;
        }

        return in_array($breed2, $this->getAllSubBreeds($breed1)->arrayResponse()->message, true);
    }

    /**
     * Sets a basic not found response and message.
     *
     * @param string $message The error message
     *
     * @return BreedUtil $this
     */
    private function setNotFoundResponse(string $message): ?self
    {
        $this->responseCode = Response::HTTP_NOT_FOUND;

        $this->response = (object) [
            'status'    => 'error',
            'message'   => $message,
            'code'      => $this->responseCode,
        ];

        return $this;
    }

    /**
     * Gets a response object.
     *
     * @return object
     */
    public function getResponse(): ?object
    {
        $response = $this->jsonResponse();
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    /**
     * Gets a response object and adds some cloudflare cache headers.
     *
     * @return object
     */
    public function getResponseWithCacheHeaders(): ?object
    {
        $response = $this->getResponse();

        $response->headers->set(
            'Cache-Control',
            'public, max-age=300, s-maxage=600, stale-while-revalidate=30'
        );

        return $response;
    }

    /**
     * Gets a response object (JSON).
     *
     * @return JsonResponse
     */
    private function jsonResponse(): ?JsonResponse
    {
        $response = new JsonResponse($this->response);
        $response->setStatusCode($this->responseCode);
        $response->headers->set('Access-Control-Allow-Origin', '*');

        return $response;
    }

    /**
     * Gets a response object (raw object from guzzle json_decode).
     *
     * @return object
     */
    private function arrayResponse(): ?object
    {
        return $this->response;
    }

    /**
     * Get the info text for a main breed.
     *
     * @param string $breed The main breed
     *
     * @return BreedUtil $this
     */
    public function mainText(string $breed): ?self
    {
        $breed = strtolower($breed);
        if ($this->mainBreedExists($breed)) {
            $suffix = "breed/$breed";

            $url = $this->endpointUrl.$suffix;

            $this->response = $this->cacheAndReturn($url, $this->cacheSeconds);

            if ($this->response->status === 'error') {
                $this->setNotFoundResponse($this->breedFileNotFound);
            }

            return $this;
        }
        $this->setNotFoundResponse($this->mainBreedNotFound);

        return $this;
    }

    /**
     * Get the info text for a sub breed.
     *
     * @param string $breed1 The main breed
     * @param string $breed2 The sub breed
     *
     * @return BreedUtil $this
     */
    public function subText(string $breed1, string $breed2): ?self
    {
        $breed1 = strtolower($breed1);
        $breed2 = strtolower($breed2);
        if ($this->mainBreedExists($breed1)) {
            if ($this->subBreedExists($breed1, $breed2)) {
                $suffix = "breed/$breed1/$breed2";

                $url = $this->endpointUrl.$suffix;

                $this->response = $this->cacheAndReturn($url, $this->cacheSeconds);

                if ($this->response->status === 'error') {
                    $this->setNotFoundResponse($this->breedFileNotFound);
                }

                return $this;
            }
            $this->setNotFoundResponse($this->subBreedNotFound);

            return $this;
        }
        $this->setNotFoundResponse($this->mainBreedNotFound);

        return $this;
    }
}
