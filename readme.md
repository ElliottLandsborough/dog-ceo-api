# Dog CEO API


**[Buy me a coffee and support the API](https://buymeacoffee.com/elliottlan)**

## Status

[![codecov](https://codecov.io/gh/ElliottLandsborough/dog-ceo-api/graph/badge.svg?token=wEfVTxeFOz)](https://codecov.io/gh/ElliottLandsborough/dog-ceo-api)
[![CircleCI](https://circleci.com/gh/ElliottLandsborough/dog-ceo-api.svg?style=svg)](https://circleci.com/gh/ElliottLandsborough/dog-ceo-api)
[![Code Style](https://github.styleci.io/repos/97956282/shield?style=flat&branch=main)](https://github.styleci.io/repos/97956282)
[![Codacy Badge](https://app.codacy.com/project/badge/Grade/28e7bd35f2fe4d42a19aec5f705c5024)](https://app.codacy.com/gh/ElliottLandsborough/dog-ceo-api/dashboard?utm_source=gh&utm_medium=referral&utm_content=&utm_campaign=Badge_grade)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![dog.ceo](https://badge.uptimerobot.com/psp/b32358a0a8b111f3e775ba869029db53.svg?style=logo&theme=dark)](https://stats.uptimerobot.com/70H4CPut5F?utm_source=status_badge&utm_medium=referral)

## Info

- Images are hosted on [Vultr, The Everywhere Cloud](https://www.vultr.com/?ref=8302423)
- To add your own images submit a pull request to https://github.com/jigsawpieces/dog-api-images
- Some API requests are cached from AWS lambda https://github.com/ElliottLandsborough/dog-ceo-api-golang


## Examples

- p5.js: https://editor.p5js.org/codingtrain/sketches/lQxT7PTKC
- Vanilla JS: https://codepen.io/elliottlan/pen/MNEWNx
- Jquery: https://codepen.io/elliottlan/pen/KOXKLG
- Flutter: https://github.com/LIVELUCKY/dogs
- Node.js: https://github.com/mrbrunelli/dog-time-decorator

## Stats

![Screenshot of statistics page](https://github.com/ElliottLandsborough/dog-ceo-api/blob/main/stats.png?raw=true)

## Dependencies

- PHP 8.4.1+ (CI and Docker use PHP 8.6)
- Symfony 8
- Composer
- Run `composer check-platform-reqs` to verify required PHP extensions.
- run `make build; make install; make test;` for unit tests

## Setup

- Clone repo
- composer install
- cd public
- php -S 127.0.0.1:6969

## .env.local

```
DOG_CEO_CACHE_KEY="something-really-secure"
DOG_CEO_LAMBDA_URI=https://example.execute-api.us-east-1.amazonaws.com/dev/
```

## Cache clear:

```
$ curl -X GET http://127.0.0.1:8000/cache-clear -H 'auth-key: something-really-secure'
```

## Response Structure

All endpoints return JSON in this format:

```json
{
  "message": "...",
  "status": "success"
}
```

The `message` field contains the actual data and varies by endpoint:
- String: single image URL
- Array: lists of breeds, sub-breeds, or multiple image URLs
- Object: breeds with their sub-breeds (key-value pairs)

Error responses include a `code` field:

```json
{
  "status": "error",
  "message": "Breed not found (main breed does not exist)",
  "code": 404
}
```

## Endpoints

The curl examples below use the production API base URL, `https://dog.ceo/api`.

### Breed Lists

#### /breeds/list/all

List all breed names including sub breeds.

Returns object with breed names as keys and sub-breed arrays as values. Empty arrays indicate no sub-breeds exist for that breed.

```json
{
  "message": {
    "affenpinscher": [],
    "bulldog": ["boston", "english", "french"],
    "hound": ["afghan", "basset", "blood", "english", "ibizan", "plott", "walker"],
    // ... 98 breeds total
  },
  "status": "success"
}
```

```bash
curl 'https://dog.ceo/api/breeds/list/all'
```

#### /breeds/list/all/random

Get random breed including any sub breeds.

```bash
curl 'https://dog.ceo/api/breeds/list/all/random'
```

#### /breeds/list/all/random/10

Get 10 random breeds including any sub breeds.

Returns at most as many breeds as exist.

```bash
curl 'https://dog.ceo/api/breeds/list/all/random/10'
```

#### /breeds/list

List all main breed names.

Returns simple array of breed names (excludes sub-breed information).

```bash
curl 'https://dog.ceo/api/breeds/list'
```

#### /breeds/list/random

Get single random main breed.

```bash
curl 'https://dog.ceo/api/breeds/list/random'
```

#### /breeds/list/random/10

Get 10 random main breeds.

Returns at most as many breeds as exist, in random order.

```bash
curl 'https://dog.ceo/api/breeds/list/random/10'
```

#### /breeds/list/subbreeds

List sub-breeds for multiple main breeds. Pass each breed as a repeated
`breeds` query parameter. A breed without sub-breeds maps to an empty array.
Requests accept up to 256 breed values and 32 KiB of query data.
Missing or empty values return `400`; invalid or unknown breed names return `404`.
Invalid-breed responses use a fixed message and include an `invalid_breed` field
with the rejected value as sent, percent-encoded: letters, digits and
`-` `.` `_` `~` stay as they are, and every other byte becomes `%XX` (so
`Pug Dog` is `Pug%20Dog`). Letter case is kept, and surrounding whitespace is
trimmed first. The field is at most 50 characters and is only cut between whole
characters, never mid-escape. Other errors omit this field. (The PHP version in
this repo differs: it keeps only the letters, lowercased, up to 50 of them.)

```bash
curl --get \
  --data-urlencode 'breeds=bulldog' \
  --data-urlencode 'breeds=retriever' \
  --data-urlencode 'breeds=terrier' \
  'https://dog.ceo/api/breeds/list/subbreeds'
```

Example response:

```json
{
  "message": {
    "bulldog": ["boston", "english", "french"],
    "beagle": []
  },
  "status": "success"
}
```

### Sub-Breed Operations

#### /breed/{breed}/list

List sub breeds for a specific breed.

Returns array of sub-breed names without the main breed prefix. Returns empty array if breed has no sub-breeds.

```bash
curl 'https://dog.ceo/api/breed/hound/list'
```

#### /breed/{breed}/list/random

List random sub breed.

Returns 404 with "Breed not found (no sub breeds exist for this main breed)" if the breed has no sub-breeds.

```bash
curl 'https://dog.ceo/api/breed/hound/list/random'
```

#### /breed/{breed}/list/random/10

List 10 random sub breeds.

Returns at most as many sub-breeds as the breed has, in random order. Returns 404 with "Breed not found (no sub breeds exist for this main breed)" if the breed has no sub-breeds.

```bash
curl 'https://dog.ceo/api/breed/hound/list/random/10'
```

### Random Images

#### /breeds/image/random

Random image from any breed.

```bash
curl 'https://dog.ceo/api/breeds/image/random'
```

The API chooses a main breed uniformly, then chooses an image from that
breed's image pool (including its sub-breeds).

#### /breeds/image/random/3

Get 3 random images from any breed.

Returns an array of unique image URLs in random order. Each image is picked the
same way as `/breeds/image/random` (a breed is chosen uniformly first), so
breeds with many photos are not over-represented. Requests are silently
capped at 1,000 images. Invalid numbers (non-numeric, zero, or negative)
default to 1 image.

```bash
curl 'https://dog.ceo/api/breeds/image/random/3'
```

### Breed Images

#### /breed/{breed}/images

Get all breed images.

**Important**: Returns images from the main breed AND all its sub-breeds combined. For example, `/breed/hound/images` returns 808 images from all hound sub-breeds (afghan, basset, blood, english, ibizan, plott, walker). No pagination is applied.

```bash
curl 'https://dog.ceo/api/breed/hound/images'
```

#### /breed/{breed}/images/random

Get random image from a breed (and all its sub-breeds).

```bash
curl 'https://dog.ceo/api/breed/hound/images/random'
```

#### /breed/{breed}/images/random/4

Get 4 random images from a breed (and all its sub-breeds).

Returns unique images in random order, capped at 1,000 and at the number of images the breed has.

```bash
curl 'https://dog.ceo/api/breed/hound/images/random/4'
```

### Sub-Breed Images

#### /breed/{breed}/{breed2}/images

Get all images from a sub breed.

```bash
curl 'https://dog.ceo/api/breed/hound/afghan/images'
```

#### /breed/{breed}/{breed2}/images/random

Get random image from a sub breed.

```bash
curl 'https://dog.ceo/api/breed/hound/afghan/images/random'
```

#### /breed/{breed}/{breed2}/images/random/5

Get 5 random images from a sub breed.

Returns unique images in random order, capped at 1,000 and at the number of images the sub-breed has.

```bash
curl 'https://dog.ceo/api/breed/hound/afghan/images/random/5'
```

### API Stats

#### /stats

Live statistics for the API server: version, uptime, memory use, how many
images and breeds are loaded, and hit counts since the server last started.
Counts are kept in memory only and reset on every restart or deploy. Served by
the Rust API that runs dog.ceo
([dog-ceo-api-rust](https://github.com/ElliottLandsborough/dog-ceo-api-rust));
the PHP version in this repo does not have it.

```bash
curl 'https://dog.ceo/api/stats'
```

Example response (shortened):

```json
{
  "message": {
    "version": "0.1.2",
    "process_started_at_unix": 1798196046,
    "uptime_seconds": 1289,
    "uptime_human": "21m29s",
    "memory": {
      "rss_bytes": 15011840,
      "rss_human": "14.3 MiB",
      "peak_rss_bytes": 15011840,
      "peak_rss_human": "14.3 MiB"
    },
    "data": { "images": 18348, "main_breeds": 112, "sub_breeds": 100 },
    "requests": {
      "total": 24514,
      "per_second_avg": 19.02,
      "by_status": { "2xx": 24311, "3xx": 0, "4xx": 203, "5xx": 0 },
      "by_code": { "200": 24311, "404": 203 }
    },
    "endpoints": [
      {
        "endpoint": "/breeds/image/random",
        "hits": 11959,
        "statuses": { "200": 11959 }
      },
      {
        "endpoint": "/breed/{breed}/images/random",
        "hits": 10439,
        "statuses": { "200": 10425, "404": 14 }
      },
      { "endpoint": "(unmatched)", "hits": 183, "statuses": { "404": 183 } }
    ]
  },
  "status": "success"
}
```

- `memory` is the server process's resident memory now and at its peak. It is
  left out on systems that do not report it.
- `endpoints` lists every route, including ones with no hits, busiest first.
  Hits are counted per route pattern such as `/breed/{breed}/images`, not per
  URL. Requests that match no route are counted under `(unmatched)`, which is
  always last.
- `statuses` splits an endpoint's hits by exact HTTP status code, leaving out
  codes it has not returned. `requests.by_code` totals them across endpoints,
  and `requests.by_status` groups them into classes.
- `per_second_avg` is the average since the server started, not a current rate.

## Understanding Sub-Breeds

Sub-breeds are variations within a main breed. Key behaviors:

- `/breed/{breed}/list` - Returns sub-breed names as array: `["afghan", "basset", ...]`
- `/breed/{breed}/images` - Returns ALL images including all sub-breeds (aggregated)
- `/breed/{breed}/{sub-breed}/images` - Returns only that specific sub-breed's images

Sub-breed names in responses do not include the main breed prefix, but image URLs use hyphenated format: `hound-afghan`.

Example breeds with sub-breeds:
- `bulldog`: boston, english, french
- `hound`: afghan, basset, blood, english, ibizan, plott, walker
- `terrier`: 25 sub-breeds including american, border, scottish, yorkshire

## Image URLs

All image URLs follow this pattern:
```
https://images.dog.ceo/breeds/{breed-subbreed}/{filename}.jpg
```

- Direct CDN links (no authentication required)
- All images are .jpg format
- Can be used directly in HTML `<img>` tags
- Example: `https://images.dog.ceo/breeds/hound-afghan/n02088094_1003.jpg`

## Error Handling

The API returns different error messages for different scenarios:

**Invalid breed name** (404):
```json
{
  "status": "error",
  "message": "Breed not found (main breed does not exist)",
  "code": 404
}
```

**Invalid sub-breed for valid breed** (404), e.g. `/breed/hound/xyz/images`:
```json
{
  "status": "error",
  "message": "Breed not found (sub breed does not exist)",
  "code": 404
}
```

**Random sub-breed requested for a breed with no sub-breeds** (404), e.g. `/breed/beagle/list/random`:
```json
{
  "status": "error",
  "message": "Breed not found (no sub breeds exist for this main breed)",
  "code": 404
}
```

**Invalid route/typo** (404), e.g. `/breed/hound/random` (missing `/images`).
There are no breed info endpoints, so `/breed/{breed}` and
`/breed/{breed}/{breed2}` get this response too:
```json
{
  "status": "error",
  "message": "Not found",
  "code": 404
}
```
### Important Notes

- **Breed names are case-insensitive**: The API accepts any letter case (`hound`, `Hound` and `HOUND` all work). Responses always use lowercase names. Use lowercase in requests anyway, because cached responses are stored per URL. Breed and sub-breed names may only contain the letters a–z; anything else returns 404.
- **Number parameters are permissive**: Non-numeric values, zero, and negative numbers all default to 1 (no error). Only plain digits are accepted, so a value with a sign such as `+5` is also treated as invalid.
- **Random count limits**: Random image count endpoints are capped at 1,000. Random breed and sub-breed lists are capped at the number of breeds or sub-breeds available.
- **No pagination**: Endpoints like `/breed/{breed}/images` return all images at once (can be hundreds).
