<?php

namespace App\Controller\Api;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class PasswordResetController extends AbstractController
{
    #[Route('/api/auth/forgot-password', name: 'api_forgot_password', methods: ['POST'])]
    public function forgotPassword(Request $request, UserRepository $userRepository, EntityManagerInterface $em): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $email = $data['email'] ?? null;

        if (!$email) {
            return $this->json(['message' => 'El correo es obligatorio'], 400);
        }

        $user = $userRepository->findOneBy(['email' => $email]);
        if (!$user) {
            // Retornamos OK por seguridad (evita enumeración de usuarios)
            return $this->json(['message' => 'Si el correo existe, el enlace ha sido generado']);
        }

        $token = bin2hex(random_bytes(32));
        $user->setResetPasswordToken($token);
        $user->setResetPasswordExpiresAt(new \DateTimeImmutable('+1 hour'));

        $em->flush();

        // En un caso real se mandaría por correo, aquí lo exponemos en la respuesta para la prueba técnica.
        $resetUrl = "http://127.0.0.1:8000/reset-password?token=" . $token;

        return $this->json([
            'message' => 'Simulación: Enlace de recuperación generado',
            'simulated_email_link' => $resetUrl,
            'token' => $token
        ]);
    }

    #[Route('/api/auth/reset-password', name: 'api_reset_password', methods: ['POST'])]
    public function resetPassword(Request $request, UserRepository $userRepository, UserPasswordHasherInterface $hasher, EntityManagerInterface $em): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $token = $data['token'] ?? null;
        $newPassword = $data['password'] ?? null;

        if (!$token || !$newPassword) {
            return $this->json(['message' => 'Faltan parámetros'], 400);
        }

        $user = $userRepository->findOneBy(['resetPasswordToken' => $token]);

        if (!$user || $user->getResetPasswordExpiresAt() < new \DateTimeImmutable()) {
            return $this->json(['message' => 'El token es inválido o ha expirado'], 400);
        }

        $user->setPassword($hasher->hashPassword($user, $newPassword));
        $user->setResetPasswordToken(null);
        $user->setResetPasswordExpiresAt(null);

        $em->flush();

        return $this->json(['message' => 'Tu contraseña ha sido actualizada correctamente']);
    }
}
