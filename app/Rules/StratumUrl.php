<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts only stratum+tcp://host:port or stratum+ssl://host:port.
 * No credentials, path, query or fragment; host must be a valid hostname or IP.
 */
class StratumUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->isValid($value)) {
            $fail('The :attribute must be a valid stratum+tcp:// or stratum+ssl:// URL with a host and port, e.g. stratum+tcp://pool.example.com:3333.');
        }
    }

    private function isValid(mixed $value): bool
    {
        if (! is_string($value) || strlen($value) > 255
            || ! preg_match('/\Astratum\+(?:tcp|ssl):\/\/(\[[0-9a-fA-F:.]+\]|[a-zA-Z0-9.-]+):([0-9]{1,5})\z/', $value, $parts)
            || (int) $parts[2] < 1 || (int) $parts[2] > 65535) {
            return false;
        }

        $host = $parts[1];

        if (str_starts_with($host, '[')) {
            return filter_var(substr($host, 1, -1), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return true;
        }

        return str_contains($host, '.')
            && ! preg_match('/\A[0-9.]+\z/', $host)
            && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }
}
