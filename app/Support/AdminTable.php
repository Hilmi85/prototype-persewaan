<?php

namespace App\Support;

use Illuminate\Http\Request;

final class AdminTable
{
    public const PER_PAGE_OPTIONS = [
        10,
        25,
        50,
        100,
    ];

    public static function perPage(
        Request $request,
        int $default = 10
    ): int {
        $perPage = (int) $request->query(
            'per_page',
            $default
        );

        return in_array(
            $perPage,
            self::PER_PAGE_OPTIONS,
            true
        )
            ? $perPage
            : $default;
    }

    public static function search(
        Request $request
    ): ?string {
        $search = trim(
            (string) $request->query(
                'search',
                ''
            )
        );

        return $search === ''
            ? null
            : $search;
    }
}
