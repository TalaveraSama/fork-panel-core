<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class UserController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Security $security,
    ) {
    }

    #[Route('/api/v1/users', name: 'api_users_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User || !$this->security->isGranted('ROLE_ADMIN')) {
            return new JsonResponse(['detail' => 'Owner or admin role required.'], Response::HTTP_FORBIDDEN);
        }

        $page = max(1, (int) $request->query->get('page', 1));
        $perPage = min(100, max(1, (int) $request->query->get('per_page', 25)));
        $q = trim((string) $request->query->get('q', ''));

        $qb = $this->em->getRepository(User::class)->findBy(['tenant' => $actor->tenant()], ['email' => 'ASC']);
        if ($q !== '') {
            $needle = mb_strtolower($q);
            $qb = array_values(array_filter($qb, static fn (User $user): bool => str_contains(mb_strtolower($user->email()), $needle)));
        }
        $total = count($qb);
        $users = array_slice($qb, ($page - 1) * $perPage, $perPage);

        return new JsonResponse([
            'data' => array_map($this->present(...), $users),
            'meta' => ['page' => $page, 'per_page' => $perPage, 'total' => $total],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(User $user): array
    {
        $roles = $user->getRoles();
        $role = match (true) {
            in_array('ROLE_OWNER', $roles, true) => 'owner',
            in_array('ROLE_ADMIN', $roles, true) => 'admin',
            in_array('ROLE_RESELLER', $roles, true) => 'reseller',
            default => 'support',
        };

        return [
            'id' => $user->id()->toRfc4122(),
            'email' => $user->email(),
            'role' => $role,
            'enabled' => $user->isEnabled(),
            'credit_cents' => $user->creditCents(),
            'created_at' => $user->createdAt()->format(\DATE_ATOM),
        ];
    }
}
