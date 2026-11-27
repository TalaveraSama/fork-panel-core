<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Stream;
use App\Entity\Tenant;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class StreamController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Security $security,
    ) {
    }

    #[Route('/api/v1/streams', name: 'api_streams_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $tenant = $this->tenant();
        if ($tenant === null) {
            return $this->problem(Response::HTTP_UNAUTHORIZED, 'Authentication required.');
        }

        $page = max(1, (int) $request->query->get('page', 1));
        $perPage = min(100, max(1, (int) $request->query->get('per_page', 25)));
        $repository = $this->em->getRepository(Stream::class);
        $criteria = ['tenant' => $tenant];

        $kind = (string) $request->query->get('kind', '');
        if ($kind !== '') {
            $criteria['kind'] = $kind;
        }

        $streams = $repository->findBy($criteria, ['createdAt' => 'DESC'], $perPage, ($page - 1) * $perPage);

        return new JsonResponse([
            'data' => array_map($this->present(...), $streams),
            'meta' => ['page' => $page, 'per_page' => $perPage, 'total' => $repository->count($criteria)],
        ]);
    }

    #[Route('/api/v1/streams', name: 'api_streams_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $tenant = $this->tenant();
        if ($tenant === null) {
            return $this->problem(Response::HTTP_UNAUTHORIZED, 'Authentication required.');
        }

        $data = $this->json($request);
        if (!is_array($data) || empty($data['name']) || empty($data['kind']) || empty($data['source_url'])) {
            return $this->problem(Response::HTTP_UNPROCESSABLE_ENTITY, 'name, kind and source_url are required.');
        }
        if (!in_array($data['kind'], Stream::KINDS, true)) {
            return $this->problem(Response::HTTP_UNPROCESSABLE_ENTITY, 'Unsupported stream kind.');
        }
        if (!Stream::isHttpUrl((string) $data['source_url'])) {
            return $this->problem(Response::HTTP_UNPROCESSABLE_ENTITY, 'source_url must be http(s).');
        }

        $stream = new Stream($tenant, (string) $data['name'], (string) $data['kind'], (string) $data['source_url']);
        $this->em->persist($stream);
        $this->em->flush();

        return new JsonResponse($this->present($stream), Response::HTTP_CREATED);
    }

    #[Route('/api/v1/streams/{id}', name: 'api_streams_show', methods: ['GET'])]
    public function show(string $id): JsonResponse
    {
        $stream = $this->find($id);

        return $stream === null
            ? $this->problem(Response::HTTP_NOT_FOUND, 'Stream not found.')
            : new JsonResponse($this->present($stream));
    }

    #[Route('/api/v1/streams/{id}', name: 'api_streams_update', methods: ['PATCH'])]
    public function update(string $id, Request $request): JsonResponse
    {
        $stream = $this->find($id);
        if ($stream === null) {
            return $this->problem(Response::HTTP_NOT_FOUND, 'Stream not found.');
        }

        $data = $this->json($request);
        if (!is_array($data)) {
            return $this->problem(Response::HTTP_UNPROCESSABLE_ENTITY, 'Invalid JSON body.');
        }

        try {
            if (isset($data['name'])) {
                $stream->rename((string) $data['name']);
            }
            if (isset($data['source_url'])) {
                $stream->changeSource((string) $data['source_url']);
            }
            if (isset($data['enabled'])) {
                $data['enabled'] ? $stream->enable() : $stream->disable();
            }
        } catch (\InvalidArgumentException $exception) {
            return $this->problem(Response::HTTP_UNPROCESSABLE_ENTITY, $exception->getMessage());
        }

        $this->em->flush();

        return new JsonResponse($this->present($stream));
    }

    #[Route('/api/v1/streams/{id}', name: 'api_streams_delete', methods: ['DELETE'])]
    public function delete(string $id): JsonResponse
    {
        $stream = $this->find($id);
        if ($stream === null) {
            return $this->problem(Response::HTTP_NOT_FOUND, 'Stream not found.');
        }

        $this->em->remove($stream);
        $this->em->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function find(string $id): ?Stream
    {
        $tenant = $this->tenant();
        if ($tenant === null) {
            return null;
        }

        try {
            $stream = $this->em->find(Stream::class, \Symfony\Component\Uid\Uuid::fromString($id));
        } catch (\InvalidArgumentException) {
            return null;
        }

        return $stream instanceof Stream && $stream->tenant()->id()->equals($tenant->id()) ? $stream : null;
    }

    private function tenant(): ?Tenant
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $user->tenant() : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Stream $stream): array
    {
        return [
            'id' => $stream->id()->toRfc4122(),
            'name' => $stream->name(),
            'kind' => $stream->kind(),
            'source_url' => $stream->sourceUrl(),
            'enabled' => $stream->enabled(),
            'created_at' => $stream->createdAt()->format(\DATE_ATOM),
        ];
    }

    private function json(Request $request): mixed
    {
        return json_decode($request->getContent(), true);
    }

    private function problem(int $status, string $detail): JsonResponse
    {
        return new JsonResponse([
            'type' => 'about:blank',
            'title' => $status === Response::HTTP_NOT_FOUND ? 'Not Found' : 'Validation failed',
            'status' => $status,
            'detail' => $detail,
        ], $status);
    }
}
