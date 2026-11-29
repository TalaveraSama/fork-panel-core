<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\AuditLog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AuditController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Security $security,
    ) {
    }

    #[Route('/api/v1/audit', name: 'api_audit_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        if (!$user instanceof User || !$this->security->isGranted('ROLE_ADMIN')) {
            return new JsonResponse([
                'type' => 'about:blank',
                'title' => 'Forbidden',
                'status' => Response::HTTP_FORBIDDEN,
                'detail' => 'Owner or admin role required.',
            ], Response::HTTP_FORBIDDEN);
        }

        $limit = min(500, max(1, (int) $request->query->get('limit', '100')));
        $logs = $this->em->getRepository(AuditLog::class)->findBy(
            ['tenant' => $user->tenant()],
            ['createdAt' => 'DESC'],
            $limit
        );

        return new JsonResponse(['data' => array_map(static fn (AuditLog $log): array => [
            'id' => $log->id()->toRfc4122(),
            'actor' => $log->actor()?->email(),
            'method' => $log->method(),
            'path' => $log->path(),
            'status' => $log->status(),
            'ip' => $log->ip(),
            'created_at' => $log->createdAt()->format(\DATE_ATOM),
        ], $logs)]);
    }
}
