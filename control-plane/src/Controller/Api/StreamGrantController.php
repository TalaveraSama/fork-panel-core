<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Line;
use App\Entity\Stream;
use App\Entity\User;
use App\Streaming\StreamGrantService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class StreamGrantController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Security $security,
        private readonly StreamGrantService $grants,
    ) {
    }

    #[Route('/api/v1/streams/{id}/grants', name: 'api_stream_grant', methods: ['POST'])]
    public function create(string $id, Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return $this->problem(Response::HTTP_UNAUTHORIZED, 'Authentication required.');
        }

        try {
            $stream = $this->em->find(Stream::class, \Symfony\Component\Uid\Uuid::fromString($id));
        } catch (\InvalidArgumentException) {
            return $this->problem(Response::HTTP_NOT_FOUND, 'Stream not found.');
        }

        if (!$stream instanceof Stream || !$stream->tenant()->id()->equals($user->tenant()->id())) {
            return $this->problem(Response::HTTP_NOT_FOUND, 'Stream not found.');
        }
        if (!$stream->enabled()) {
            return $this->problem(Response::HTTP_UNPROCESSABLE_ENTITY, 'Stream is disabled.');
        }

        $data = json_decode($request->getContent(), true);
        $lineId = is_array($data) ? ($data['line_id'] ?? null) : null;
        if (!is_string($lineId) || $lineId === '') {
            return $this->problem(Response::HTTP_UNPROCESSABLE_ENTITY, 'line_id is required.');
        }

        try {
            $line = $this->em->find(Line::class, \Symfony\Component\Uid\Uuid::fromString($lineId));
        } catch (\InvalidArgumentException) {
            return $this->problem(Response::HTTP_NOT_FOUND, 'Line not found.');
        }

        if (!$line instanceof Line || !$line->tenant()->id()->equals($user->tenant()->id())) {
            return $this->problem(Response::HTTP_NOT_FOUND, 'Line not found.');
        }
        if ($line->status() !== 'active') {
            return $this->problem(Response::HTTP_UNPROCESSABLE_ENTITY, 'Line is not active.');
        }

        return new JsonResponse($this->grants->issue($stream, $line), Response::HTTP_CREATED);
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
