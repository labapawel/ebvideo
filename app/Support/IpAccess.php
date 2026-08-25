<?php

namespace App\Support;

use App\Models\IpWhitelist;
use Illuminate\Support\Facades\Cache;

/**
 * Sprawdza, czy adres IP mieści się w puli uznanej za "sieć wewnętrzną".
 *
 * Źródłem prawdy jest tabela ip_whitelists (pojedyncze IP lub notacja CIDR),
 * uzupełniona o zawsze dozwolone adresy pętli zwrotnej.
 */
class IpAccess
{
    private const CACHE_KEY = 'ip_whitelist.active';

    private const CACHE_TTL = 300;

    /** @var list<string> */
    private const ALWAYS_ALLOWED = ['127.0.0.1', '::1'];

    /**
     * Czy podany adres należy do sieci wewnętrznej.
     */
    public function allows(?string $ip): bool
    {
        if ($ip === null || $ip === '') {
            return false;
        }

        if (in_array($ip, self::ALWAYS_ALLOWED, true)) {
            return true;
        }

        foreach ($this->ranges() as $range) {
            if ($this->matches($ip, $range)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Aktywne wpisy z whitelisty (cache'owane, bo pytamy o nie przy każdym segmencie .ts).
     *
     * @return list<string>
     */
    public function ranges(): array
    {
        return Cache::remember(
            self::CACHE_KEY,
            self::CACHE_TTL,
            fn () => IpWhitelist::query()->active()->pluck('ip_or_cidr')->all(),
        );
    }

    /**
     * Czyści cache – wołane po każdej zmianie whitelisty.
     */
    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Dopasowanie adresu do pojedynczego IP lub podsieci w notacji CIDR.
     */
    public function matches(string $ip, string $range): bool
    {
        $range = trim($range);

        if ($range === '') {
            return false;
        }

        if (! str_contains($range, '/')) {
            return $this->normalize($ip) === $this->normalize($range);
        }

        [$subnet, $bits] = explode('/', $range, 2);

        if (! is_numeric($bits)) {
            return false;
        }

        $bits = (int) $bits;
        $ipBin = @inet_pton($ip);
        $subnetBin = @inet_pton(trim($subnet));

        if ($ipBin === false || $subnetBin === false) {
            return false;
        }

        // Adresy IPv4 i IPv6 nigdy się nie porównują między sobą.
        if (strlen($ipBin) !== strlen($subnetBin)) {
            return false;
        }

        $maxBits = strlen($ipBin) * 8;

        if ($bits < 0 || $bits > $maxBits) {
            return false;
        }

        $wholeBytes = intdiv($bits, 8);
        $remainingBits = $bits % 8;

        if ($wholeBytes > 0 && strncmp($ipBin, $subnetBin, $wholeBytes) !== 0) {
            return false;
        }

        if ($remainingBits === 0) {
            return true;
        }

        $mask = ~((1 << (8 - $remainingBits)) - 1) & 0xFF;

        return (ord($ipBin[$wholeBytes]) & $mask) === (ord($subnetBin[$wholeBytes]) & $mask);
    }

    private function normalize(string $ip): string
    {
        $packed = @inet_pton($ip);

        return $packed === false ? $ip : $packed;
    }
}
