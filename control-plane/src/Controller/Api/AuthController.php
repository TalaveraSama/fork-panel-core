<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Repository\UserRepository;
use App\Security\JwtService;
use App\Security\LoginAttemptService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class AuthController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly JwtService $jwt,
        private readonly LoginAttemptService $attempts,
    ) {
    }

    #[Route('/api/v1/auth/login', name: 'api_login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!is_array($data) || empty($data['email']) || empty($data['password'])) {
            return $this->problem(Response::HTTP_UNPROCESSABLE_ENTITY, 'Email and password are required.');
        }

        $email = (string) $data['email'];
        $ip = $request->getClientIp();
        if ($this->attempts->blocked($email, $ip)) {
            return $this->problem(Response::HTTP_TOO_MANY_REQUESTS, 'Too many failed attempts. Try again later.');
        }

        $user = $this->users->loadUserByIdentifier($email);
        if ($user === null || !$user->isEnabled() || !$this->hasher->isPasswordValid($user, (string) $data['password'])) {
            $this->attempts->record($email, $ip);

            return $this->problem(Response::HTTP_UNAUTHORIZED, 'Invalid credentials.');
        }

        $this->attempts->clear($email, $ip);

        return new JsonResponse([
            'access_token' => $this->jwt->issue($user),
            'expires_in' => $this->jwt->ttl(),
            'token_type' => 'Bearer',
        ]);
    }

    #[Route('/api/v1/auth/me', name: 'api_me', methods: ['GET'])]
    public function me(Security $security): JsonResponse
    {
        $user = $security->getUser();
        if (!$user instanceof \App\Entity\User) {
            return $this->problem(Response::HTTP_UNAUTHORIZED, 'Authentication required.');
        }

        return new JsonResponse([
            'id' => $user->id()->toRfc4122(),
            'email' => $user->email(),
            'role' => $this->primaryRole($user->getRoles()),
            'tenant' => $user->tenant()->id()->toRfc4122(),
        ]);
    }

    /**
     * @param list<string> $roles
     */
    private function primaryRole(array $roles): string
    {
        foreach (['ROLE_OWNER', 'ROLE_ADMIN', 'ROLE_RESELLER', 'ROLE_SUPPORT'] as $role) {
            if (in_array($role, $roles, true)) {
                return strtolower(substr($role, 5));
            }
        }

        return 'user';
    }

    private function problem(int $status, string $detail): JsonResponse
    {
        return new JsonResponse([
            'type' => 'about:blank',
            'title' => Response::HTTP_UNAUTHORIZED === $status ? 'Unauthorized' : ($status === Response::HTTP_TOO_MANY_REQUESTS ? 'Too Many Requests' : 'Validation failed'),
            'status' => $status,
            'detail' => $detail,
        ], $status);
    }
}
