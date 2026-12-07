<?php

class RequestSecurityHelper
{
    public static function enforceSameOriginJson(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }

        $source = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';

        if ($source === '') {
            self::reject('Solicitud bloqueada por validacion CSRF');
        }

        $sourceParts = parse_url($source);
        $requestScheme = self::getRequestScheme();
        $requestHost = $_SERVER['HTTP_HOST'] ?? '';
        $requestParts = parse_url($requestScheme . '://' . $requestHost);

        if (!is_array($sourceParts) || !is_array($requestParts)) {
            self::reject('Origen no permitido');
        }

        $sourceScheme = strtolower($sourceParts['scheme'] ?? '');
        $requestPartsScheme = strtolower($requestParts['scheme'] ?? '');
        $sourceHost = strtolower($sourceParts['host'] ?? '');
        $requestParsedHost = strtolower($requestParts['host'] ?? '');
        $sameHost = $sourceHost !== '' && $sourceHost === $requestParsedHost;
        $sameScheme = $sourceScheme === $requestPartsScheme;
        $samePort = self::getPort($sourceParts) === self::getPort($requestParts);

        if (!$sameHost || !$sameScheme || !$samePort) {
            self::reject('Origen no permitido');
        }
    }

    private static function getRequestScheme(): string
    {
        $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
        if (is_string($forwardedProto)) {
            $forwardedProto = strtolower(trim(explode(',', $forwardedProto, 2)[0]));
            if (in_array($forwardedProto, ['http', 'https'], true)) {
                return $forwardedProto;
            }
        }

        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    }

    private static function getPort(array $urlParts): ?int
    {
        if (isset($urlParts['port'])) {
            return $urlParts['port'];
        }

        $defaultPorts = ['http' => 80, 'https' => 443];
        $scheme = strtolower($urlParts['scheme'] ?? '');

        return $defaultPorts[$scheme] ?? null;
    }

    private static function reject(string $message): void
    {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => $message
        ]);
        exit;
    }
}