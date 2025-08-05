<?php

declare(strict_types=1);

namespace App\Controller\V1;

use App\DTO\CountryCreateRequest;
use App\DTO\CountryUpdateRequest;
use App\Entity\Country;
use App\Exception\CountryNotFoundException;
use App\Exception\ValidationException;
use App\Repository\CountryRepository;
use Nelmio\ApiDocBundle\Annotation\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/countries', name: 'api_v1_countries_')]
#[OA\Tag(name: 'Countries')]
class CountryController extends AbstractController
{
    public function __construct(
        private readonly CountryRepository $countryRepository,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v1/countries',
        summary: 'Get all countries',
        description: 'Retrieve a list of all countries',
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of countries',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: new Model(type: Country::class, groups: ['country:read']))
                )
            )
        ]
    )]
    public function list(): JsonResponse
    {
        $countries = $this->countryRepository->findAllOrderedByName();
        
        return $this->json($countries, Response::HTTP_OK, [], [
            'groups' => ['country:read']
        ]);
    }

    #[Route('/{uuid}', name: 'get', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v1/countries/{uuid}',
        summary: 'Get a country by UUID',
        description: 'Retrieve a specific country by its UUID',
        parameters: [
            new OA\Parameter(
                name: 'uuid',
                description: 'Country UUID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string', format: 'uuid')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Country data',
                content: new OA\JsonContent(ref: new Model(type: Country::class, groups: ['country:read']))
            ),
            new OA\Response(response: 404, description: 'Country not found')
        ]
    )]
    public function get(string $uuid): JsonResponse
    {
        $country = $this->countryRepository->findByUuid($uuid);
        
        if (!$country) {
            throw new CountryNotFoundException($uuid);
        }
        
        return $this->json($country, Response::HTTP_OK, [], [
            'groups' => ['country:read']
        ]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    #[OA\Post(
        path: '/api/v1/countries',
        summary: 'Create a new country',
        description: 'Create a new country (requires authentication)',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: new Model(type: CountryCreateRequest::class))
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Country created',
                content: new OA\JsonContent(ref: new Model(type: Country::class, groups: ['country:read']))
            ),
            new OA\Response(response: 400, description: 'Validation error'),
            new OA\Response(response: 401, description: 'Authentication required')
        ]
    )]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return $this->json(['error' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
        }
        
        $createRequest = $this->serializer->denormalize($data, CountryCreateRequest::class);
        $violations = $this->validator->validate($createRequest);
        
        if (count($violations) > 0) {
            throw new ValidationException($this->formatViolations($violations));
        }
        
        // Check if country with UUID already exists
        if ($this->countryRepository->findByUuid($createRequest->uuid)) {
            return $this->json(['error' => 'Country with this UUID already exists'], Response::HTTP_CONFLICT);
        }
        
        $country = new Country();
        $this->mapRequestToEntity($createRequest, $country);
        
        $this->countryRepository->save($country);
        
        return $this->json($country, Response::HTTP_CREATED, [], [
            'groups' => ['country:read']
        ]);
    }

    #[Route('/{uuid}', name: 'update', methods: ['PATCH'])]
    #[IsGranted('ROLE_ADMIN')]
    #[OA\Patch(
        path: '/api/v1/countries/{uuid}',
        summary: 'Update a country',
        description: 'Update an existing country (requires authentication)',
        parameters: [
            new OA\Parameter(
                name: 'uuid',
                description: 'Country UUID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string', format: 'uuid')
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: new Model(type: CountryUpdateRequest::class))
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Country updated',
                content: new OA\JsonContent(ref: new Model(type: Country::class, groups: ['country:read']))
            ),
            new OA\Response(response: 400, description: 'Validation error'),
            new OA\Response(response: 401, description: 'Authentication required'),
            new OA\Response(response: 404, description: 'Country not found')
        ]
    )]
    public function update(string $uuid, Request $request): JsonResponse
    {
        $country = $this->countryRepository->findByUuid($uuid);
        
        if (!$country) {
            throw new CountryNotFoundException($uuid);
        }
        
        $data = json_decode($request->getContent(), true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return $this->json(['error' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
        }
        
        $updateRequest = $this->serializer->denormalize($data, CountryUpdateRequest::class);
        $violations = $this->validator->validate($updateRequest);
        
        if (count($violations) > 0) {
            throw new ValidationException($this->formatViolations($violations));
        }
        
        $this->mapUpdateRequestToEntity($updateRequest, $country);
        
        $this->countryRepository->save($country);
        
        return $this->json($country, Response::HTTP_OK, [], [
            'groups' => ['country:read']
        ]);
    }

    #[Route('/{uuid}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    #[OA\Delete(
        path: '/api/v1/countries/{uuid}',
        summary: 'Delete a country',
        description: 'Delete a country (requires authentication)',
        parameters: [
            new OA\Parameter(
                name: 'uuid',
                description: 'Country UUID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string', format: 'uuid')
            )
        ],
        responses: [
            new OA\Response(response: 204, description: 'Country deleted'),
            new OA\Response(response: 401, description: 'Authentication required'),
            new OA\Response(response: 404, description: 'Country not found')
        ]
    )]
    public function delete(string $uuid): JsonResponse
    {
        $country = $this->countryRepository->findByUuid($uuid);
        
        if (!$country) {
            throw new CountryNotFoundException($uuid);
        }
        
        $this->countryRepository->remove($country);
        
        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function mapRequestToEntity(CountryCreateRequest $request, Country $country): void
    {
        $country->setUuid($request->uuid)
            ->setName($request->name)
            ->setRegion($request->region)
            ->setSubRegion($request->subRegion)
            ->setDemonym($request->demonym)
            ->setPopulation($request->population)
            ->setIndependent($request->independent)
            ->setFlag($request->flag)
            ->setCurrency($request->currency);
    }

    private function mapUpdateRequestToEntity(CountryUpdateRequest $request, Country $country): void
    {
        if ($request->name !== null) {
            $country->setName($request->name);
        }
        if ($request->region !== null) {
            $country->setRegion($request->region);
        }
        if ($request->subRegion !== null) {
            $country->setSubRegion($request->subRegion);
        }
        if ($request->demonym !== null) {
            $country->setDemonym($request->demonym);
        }
        if ($request->population !== null) {
            $country->setPopulation($request->population);
        }
        if ($request->independent !== null) {
            $country->setIndependent($request->independent);
        }
        if ($request->flag !== null) {
            $country->setFlag($request->flag);
        }
        if ($request->currency !== null) {
            $country->setCurrency($request->currency);
        }
    }

    private function formatViolations($violations): array
    {
        $errors = [];
        foreach ($violations as $violation) {
            $errors[] = [
                'property' => $violation->getPropertyPath(),
                'message' => $violation->getMessage(),
                'invalidValue' => $violation->getInvalidValue(),
            ];
        }
        return $errors;
    }
}