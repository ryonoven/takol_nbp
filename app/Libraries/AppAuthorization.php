<?php

namespace App\Libraries;

use Myth\Auth\Authorization\FlatAuthorization;

/**
 * Otorisasi Myth Auth dengan alias peran.
 *
 * Peran "kbo" (Kepala Bagian Operasional) memiliki hak yang sama dengan "pe" (Pejabat Eksekutif):
 * setiap pengecekan grup 'pe' (nama) atau 4 (id) — via in_groups(), inGroup(), maupun filter role:pe —
 * juga lolos untuk user ber-peran kbo. Dengan begitu seluruh halaman input tidak perlu diubah satu per satu.
 */
class AppAuthorization extends FlatAuthorization
{
    /** peran yang dicek => peran lain yang setara */
    public const ALIASES = ['pe' => ['kbo']];

    /** id grup asal (auth_groups.id) => nama grup asal */
    private const ALIAS_IDS = [4 => 'pe'];

    public function inGroup($groups, int $userId)
    {
        $groups = is_array($groups) ? $groups : [$groups];
        foreach ($groups as $g) {
            $name = is_numeric($g) ? (self::ALIAS_IDS[(int) $g] ?? null) : $g;
            if ($name !== null && isset(self::ALIASES[$name])) {
                $groups = array_merge($groups, self::ALIASES[$name]);
            }
        }
        return parent::inGroup(array_values(array_unique($groups, SORT_REGULAR)), $userId);
    }
}
