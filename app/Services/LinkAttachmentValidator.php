<?php

namespace App\Services;

/**
 * BRD FR-004: validasi URL link attachment.
 * - Wajib https:// (atau http:// jika config movadone.attachment.allow_http=true).
 * - Optional whitelist domain via config.
 * - Tidak menghit jaringan (URL hidup tidak dijamin, hanya format).
 */
class LinkAttachmentValidator
{
    /** @return array{valid:bool, error?:string, normalized?:string} */
    public function validate(?string $url): array
    {
        $url = trim((string) $url);
        if ($url === '') {
            return ['valid' => false, 'error' => 'URL tidak boleh kosong.'];
        }

        if (strlen($url) > 2048) {
            return ['valid' => false, 'error' => 'URL terlalu panjang (maks 2048 karakter).'];
        }

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return ['valid' => false, 'error' => 'Format URL tidak valid.'];
        }

        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return ['valid' => false, 'error' => 'Format URL tidak valid.'];
        }

        $scheme = strtolower($parts['scheme']);
        $allowHttp = (bool) config('movadone.attachment.allow_http', false);

        $allowedSchemes = $allowHttp ? ['http', 'https'] : ['https'];
        if (! in_array($scheme, $allowedSchemes, true)) {
            return [
                'valid' => false,
                'error' => $allowHttp
                    ? 'Hanya skema http:// atau https:// yang diizinkan.'
                    : 'Wajib menggunakan https://',
            ];
        }

        $whitelist = (array) config('movadone.attachment.link_domain_whitelist', []);
        if (! empty($whitelist)) {
            $host = strtolower($parts['host']);
            $ok = false;
            foreach ($whitelist as $domain) {
                $domain = strtolower(trim($domain));
                if ($domain === '') continue;
                if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                    $ok = true;
                    break;
                }
            }
            if (! $ok) {
                return [
                    'valid' => false,
                    'error' => 'Domain tidak diizinkan. Daftar diizinkan: ' . implode(', ', $whitelist),
                ];
            }
        }

        return ['valid' => true, 'normalized' => $url];
    }
}
