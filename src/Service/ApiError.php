<?php
declare(strict_types=1);
namespace App\Service;
use Symfony\Component\HttpFoundation\JsonResponse;
final class ApiError
{
    public static function response(int $status, string $code, string $message, array $fields = []): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];
        if ($fields !== []) $error['fields'] = $fields;
        return new JsonResponse(['error' => $error], $status);
    }
    public static function validation(array $fields): JsonResponse
    {
        return self::response(422, 'validation_failed', 'The payload has invalid fields.', $fields);
    }
}
