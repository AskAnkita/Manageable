<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use IntlTimeZone;
use Locale;

/**
 * The time zone list as a person reads it: grouped by country, named after the
 * city, and stamped with the UTC offset in force right now.
 *
 * @phpstan-type TimezoneEntry array{identifier: string, city: string, country: string, offset: string, abbreviation: string, search: string}
 */
class TimezoneCatalog
{
    /**
     * The zones that belong to no country (UTC and the fixed Etc/GMT offsets)
     * are gathered here, and this group is always listed last.
     */
    public const UNPLACED_GROUP = 'UTC & fixed offsets';

    /**
     * Built once per request: the identifier list and its ICU lookups do not
     * change while the process is alive.
     *
     * @var array<string, array<int, TimezoneEntry>>|null
     */
    private static ?array $groups = null;

    /**
     * Every selectable zone, keyed by country name.
     *
     * A zone named in `$include` that the current PHP build does not list — a
     * backwards compatible alias such as `Asia/Calcutta`, which is what some
     * browsers report — is added so an account already saved with it can still
     * see its own zone selected.
     *
     * @return array<string, array<int, TimezoneEntry>>
     */
    public function grouped(?string $include = null): array
    {
        $groups = self::$groups ??= $this->build();

        if ($include === null || $this->contains($groups, $include)) {
            return $groups;
        }

        $entry = $this->describe($include);

        if ($entry === null) {
            return $groups;
        }

        $groups[$entry['country']][] = $entry;

        return $this->sort($groups);
    }

    /**
     * The one-line description of a zone, as the closed control shows it.
     */
    public function label(string $identifier): string
    {
        $entry = $this->describe($identifier);

        if ($entry === null) {
            return str_replace('_', ' ', $identifier);
        }

        return $entry['country'] === self::UNPLACED_GROUP
            ? $entry['city']
            : $entry['city'].' — '.$entry['country'];
    }

    /**
     * @return array<string, array<int, TimezoneEntry>>
     */
    private function build(): array
    {
        $groups = [];

        foreach (timezone_identifiers_list(DateTimeZone::ALL) as $identifier) {
            $entry = $this->describe($identifier);

            if ($entry !== null) {
                $groups[$entry['country']][] = $entry;
            }
        }

        return $this->sort($groups);
    }

    /**
     * @return TimezoneEntry|null
     */
    private function describe(string $identifier): ?array
    {
        try {
            $zone = new DateTimeZone($identifier);
        } catch (\Exception) {
            return null;
        }

        $now = new DateTimeImmutable('now', $zone);
        $country = $this->country($identifier, $zone);
        $separator = strrpos($identifier, '/');
        $city = str_replace('_', ' ', $separator === false ? $identifier : substr($identifier, $separator + 1));
        $offset = 'GMT'.$now->format('P');
        $abbreviation = $now->format('T');

        return [
            'identifier' => $identifier,
            'city' => $city,
            'country' => $country,
            'offset' => $offset,
            'abbreviation' => ctype_alpha($abbreviation) ? $abbreviation : '',
            'search' => $this->searchable([
                $city,
                $country,
                $identifier,
                str_replace(['/', '_'], ' ', $identifier),
                $offset,
                str_replace(':', '', $offset),
                $abbreviation,
            ]),
        ];
    }

    /**
     * The country a zone sits in. ICU knows the aliases PHP's own location data
     * does not, so it is asked first; `001` is ICU for "the whole world".
     */
    private function country(string $identifier, DateTimeZone $zone): string
    {
        $code = IntlTimeZone::getRegion($identifier) ?: ($zone->getLocation()['country_code'] ?? '');

        if ($code === '' || $code === '001' || $code === '??') {
            return self::UNPLACED_GROUP;
        }

        $name = Locale::getDisplayRegion('-'.$code, 'en');

        return $name === '' ? $code : $name;
    }

    /**
     * Everything a person might type to find a zone, folded to plain lowercase
     * ASCII so that "Asuncion" finds "Asunción".
     *
     * @param  array<int, string>  $parts
     */
    private function searchable(array $parts): string
    {
        $text = implode(' ', array_filter($parts));
        $folded = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text);

        return $folded === false ? mb_strtolower($text) : $folded;
    }

    /**
     * @param  array<string, array<int, TimezoneEntry>>  $groups
     */
    private function contains(array $groups, string $identifier): bool
    {
        foreach ($groups as $entries) {
            foreach ($entries as $entry) {
                if ($entry['identifier'] === $identifier) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Countries alphabetically with the unplaced zones last, and each country's
     * zones ordered west to east, then by city.
     *
     * @param  array<string, array<int, TimezoneEntry>>  $groups
     * @return array<string, array<int, TimezoneEntry>>
     */
    private function sort(array $groups): array
    {
        $unplaced = $groups[self::UNPLACED_GROUP] ?? null;
        unset($groups[self::UNPLACED_GROUP]);

        ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);

        if ($unplaced !== null) {
            $groups[self::UNPLACED_GROUP] = $unplaced;
        }

        foreach ($groups as $country => $entries) {
            usort($entries, fn (array $a, array $b): int => [$a['offset'], $a['city']] <=> [$b['offset'], $b['city']]);
            $groups[$country] = $entries;
        }

        return $groups;
    }
}
