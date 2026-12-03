<?php

namespace App\ViewModels;

/**
 * Port of brokerStatsFrom() in BrokersPage.jsx: the broker directory is derived from public listings,
 * grouped by broker e-mail. "Đã bán" counts SOLD listings among them.
 */
class BrokerCard
{
    /**
     * @param  list<ListingView>  $listings
     * @param  list<string>  $wards
     * @param  list<string>  $specialties
     */
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $avatarUrl,
        public readonly string $facebook,
        public readonly string $tiktok,
        public readonly array $listings,
        public readonly array $wards,
        public readonly array $specialties,
        public readonly int $closedDeals,
    ) {
    }

    /**
     * @param  iterable<ListingView>  $listings
     * @return list<self>
     */
    public static function fromListings(iterable $listings): array
    {
        $groups = [];
        foreach ($listings as $listing) {
            $broker = $listing->broker;
            $name = $broker['name'] !== '' ? $broker['name'] : 'Môi giới Công Tín Land';
            $email = $broker['email'] !== ''
                ? $broker['email']
                : preg_replace('/\s+/u', '.', mb_strtolower($name)).'@congtinland.vn';
            $groups[$email] ??= [
                'name' => $name,
                'avatarUrl' => $broker['avatarUrl'],
                'facebook' => $broker['facebook'],
                'tiktok' => $broker['tiktok'],
                'listings' => [],
                'wards' => [],
                'categories' => [],
            ];
            $groups[$email]['listings'][] = $listing;
            if ($listing->ward !== '') {
                $groups[$email]['wards'][$listing->ward] = true;
            }
            $groups[$email]['categories'][self::categoryLabel($listing->category)] = true;
        }

        $cards = [];
        foreach ($groups as $email => $group) {
            $sold = count(array_filter($group['listings'], fn (ListingView $listing) => $listing->rawStatus === 'SOLD'
                || $listing->statusLabel === 'Đã bán'));
            $cards[] = new self(
                name: $group['name'],
                email: (string) $email,
                avatarUrl: $group['avatarUrl'],
                facebook: $group['facebook'],
                tiktok: $group['tiktok'],
                listings: $group['listings'],
                wards: array_keys($group['wards']),
                specialties: array_keys($group['categories']),
                closedDeals: $sold,
            );
        }

        return $cards;
    }

    /**
     * Ward filter, name filter (lower-case substring) and sort, as the React useMemo does.
     *
     * @param  list<self>  $cards
     * @return list<self>
     */
    public static function filterAndSort(array $cards, string $query, string $ward, string $sort): array
    {
        $normalizedQuery = mb_strtolower(trim($query));
        $filtered = array_values(array_filter($cards, fn (self $card) => ($ward === 'all' || in_array($ward, $card->wards, true))
            && ($normalizedQuery === '' || str_contains(mb_strtolower($card->name), $normalizedQuery))));
        // usort is stable (PHP 8), like Array.prototype.sort, so ties keep first-appearance order.
        usort($filtered, fn (self $a, self $b) => $sort === 'most-listings'
            ? count($b->listings) <=> count($a->listings)
            : $b->closedDeals <=> $a->closedDeals);

        return $filtered;
    }

    private static function categoryLabel(string $category): string
    {
        return match ($category) {
            'tro' => 'Phòng trọ',
            'dat', 'land' => 'Đất nền',
            'apartment' => 'Căn hộ',
            default => 'Nhà phố',
        };
    }
}
