<?php

namespace App\Support;

class DnsTxtLookup
{
    /**
     * @return array<int, string>
     */
    public function txt(string $host): array
    {
        $records = @dns_get_record($host, DNS_TXT);

        if ($records === false) {
            return [];
        }

        return collect($records)
            ->map(fn (array $record): string => is_array($record['txt'] ?? null)
                ? implode('', $record['txt'])
                : (string) ($record['txt'] ?? ''))
            ->filter(fn (string $value): bool => $value !== '')
            ->values()
            ->all();
    }
}
