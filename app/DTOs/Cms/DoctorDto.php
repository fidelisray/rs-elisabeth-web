<?php

namespace App\DTOs\Cms;

final class DoctorDto
{
    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    private function __construct(private readonly array $data) {}

    public function toArray(): array
    {
        $result = [
            'paramedic_code' => (string) $this->data['paramedic_code'],
            'name' => (string) $this->data['name'],
            'is_active' => (bool) ($this->data['is_active'] ?? false),
            'is_profile_complete' => (bool) ($this->data['is_profile_complete'] ?? false),
        ];

        foreach (['specialty_name', 'specialty_code', 'service_unit_name', 'bio'] as $field) {
            $value = $this->data[$field] ?? null;
            $result[$field] = is_string($value) && trim($value) !== '' ? trim($value) : null;
        }

        $result['specializations'] = $this->normalizeSpecializations($this->data['specializations'] ?? null);
        $result['education'] = $this->normalizeEducation($this->data['education'] ?? null);
        $result['certifications'] = $this->normalizeCertifications($this->data['certifications'] ?? null);

        return $result;
    }

    /**
     * @return list<string>
     */
    private function normalizeSpecializations(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $items = [];
        foreach ($raw as $entry) {
            if (is_string($entry) && trim($entry) !== '') {
                $items[] = trim($entry);
            }
        }

        return $items;
    }

    /**
     * @return list<array{degree: ?string, institution: string, year: ?string}>
     */
    private function normalizeEducation(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $items = [];
        foreach ($raw as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $degree = isset($entry['degree']) && is_string($entry['degree']) && trim($entry['degree']) !== ''
                ? trim($entry['degree'])
                : null;
            $institution = isset($entry['institution']) && is_string($entry['institution']) && trim($entry['institution']) !== ''
                ? trim($entry['institution'])
                : '';
            $year = isset($entry['year']) && is_string($entry['year']) && trim($entry['year']) !== ''
                ? trim($entry['year'])
                : null;

            if ($institution === '' && $degree === null) {
                continue;
            }

            $items[] = [
                'degree' => $degree,
                'institution' => $institution,
                'year' => $year,
            ];
        }

        return $items;
    }

    /**
     * @return list<array{title: string, issuer: ?string, year: ?string}>
     */
    private function normalizeCertifications(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $items = [];
        foreach ($raw as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = isset($entry['title']) && is_string($entry['title']) && trim($entry['title']) !== ''
                ? trim($entry['title'])
                : '';
            $issuer = isset($entry['issuer']) && is_string($entry['issuer']) && trim($entry['issuer']) !== ''
                ? trim($entry['issuer'])
                : null;
            $year = isset($entry['year']) && is_string($entry['year']) && trim($entry['year']) !== ''
                ? trim($entry['year'])
                : null;

            if ($title === '') {
                continue;
            }

            $items[] = [
                'title' => $title,
                'issuer' => $issuer,
                'year' => $year,
            ];
        }

        return $items;
    }
}
