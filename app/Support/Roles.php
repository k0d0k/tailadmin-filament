<?php

namespace App\Support;

/**
 * Canonical role taxonomy of the SaaS boilerplate.
 *
 * Roles are split in two scopes:
 *  - `central`: operated by the Super Admin and Operator across the central and
 *    every tenant database.
 *  - `tenant` : provisioned for every unit, each carrying a unit visibility
 *    scope (`all`, `own` or `self`).
 */
class Roles
{
    /* Central roles */
    public const SUPER_ADMIN = 'super_admin';
    public const OPERATOR = 'operator';

    /* Tenant (unit) roles */
    public const PRINCIPAL = 'principal';
    public const ADMIN_PRINCIPAL = 'admin_principal';
    public const MANAJEMEN = 'manajemen';
    public const BAGIAN_UMUM_MANAGER = 'bagian_umum_manager';
    public const BAGIAN_UMUM_STAF = 'bagian_umum_staf';
    public const KEUANGAN_MANAGER = 'keuangan_manager';
    public const KEUANGAN_STAFF = 'keuangan_staff';
    public const KEUANGAN_LOKET = 'keuangan_loket';
    public const UNIT_ADMIN = 'unit_admin';
    public const KEPALA_SEKOLAH = 'kepala_sekolah';
    public const WALI_KELAS = 'wali_kelas';
    public const GURU = 'guru';
    public const ASRAMA_MANAGER = 'asrama_manager';
    public const ASRAMA_STAFF = 'asrama_staff';
    public const KETUA_KAMAR = 'ketua_kamar';
    public const KEAMANAN_MANAGER = 'keamanan_manager';
    public const KEAMANAN = 'keamanan';
    public const ORANG_TUA = 'orang_tua';
    public const PETUGAS_PIKET_MANAGER = 'petugas_piket_manager';
    public const PETUGAS_PIKET = 'petugas_piket';
    public const SISWA = 'siswa';

    /**
     * Generic fallback role for accounts without a business role. It is not
     * part of the provisioned unit roles.
     */
    public const USER = 'user';

    /**
     * Full definition of every role: its scope (`central` / `tenant`), the unit
     * visibility (`all` / `own` / `self`) and a human readable label.
     *
     * @return array<string, array{scope: string, unit_scope: string, label: string}>
     */
    public static function definitions(): array
    {
        return [
            /* Central */
            self::SUPER_ADMIN => ['scope' => 'central', 'unit_scope' => 'all', 'label' => 'Super Admin'],
            self::OPERATOR => ['scope' => 'central', 'unit_scope' => 'all', 'label' => 'Operator'],

            /* Tenant (unit) */
            self::PRINCIPAL => ['scope' => 'tenant', 'unit_scope' => 'all', 'label' => 'Principal'],
            self::ADMIN_PRINCIPAL => ['scope' => 'tenant', 'unit_scope' => 'all', 'label' => 'Admin Principal'],
            self::MANAJEMEN => ['scope' => 'tenant', 'unit_scope' => 'all', 'label' => 'Manajemen'],
            self::BAGIAN_UMUM_MANAGER => ['scope' => 'tenant', 'unit_scope' => 'all', 'label' => 'Bagian Umum Manager'],
            self::BAGIAN_UMUM_STAF => ['scope' => 'tenant', 'unit_scope' => 'all', 'label' => 'Bagian Umum Staf'],
            self::KEUANGAN_MANAGER => ['scope' => 'tenant', 'unit_scope' => 'all', 'label' => 'Keuangan Manager'],
            self::KEUANGAN_STAFF => ['scope' => 'tenant', 'unit_scope' => 'all', 'label' => 'Keuangan Staff'],
            self::KEUANGAN_LOKET => ['scope' => 'tenant', 'unit_scope' => 'all', 'label' => 'Keuangan Loket'],
            self::UNIT_ADMIN => ['scope' => 'tenant', 'unit_scope' => 'all', 'label' => 'Unit Admin'],
            self::KEPALA_SEKOLAH => ['scope' => 'tenant', 'unit_scope' => 'own', 'label' => 'Kepala Sekolah'],
            self::WALI_KELAS => ['scope' => 'tenant', 'unit_scope' => 'own', 'label' => 'Wali Kelas'],
            self::GURU => ['scope' => 'tenant', 'unit_scope' => 'own', 'label' => 'Guru'],
            self::ASRAMA_MANAGER => ['scope' => 'tenant', 'unit_scope' => 'own', 'label' => 'Asrama Manager'],
            self::ASRAMA_STAFF => ['scope' => 'tenant', 'unit_scope' => 'own', 'label' => 'Asrama Staff'],
            self::KETUA_KAMAR => ['scope' => 'tenant', 'unit_scope' => 'own', 'label' => 'Ketua Kamar'],
            self::KEAMANAN_MANAGER => ['scope' => 'tenant', 'unit_scope' => 'all', 'label' => 'Keamanan Manager'],
            self::KEAMANAN => ['scope' => 'tenant', 'unit_scope' => 'own', 'label' => 'Keamanan'],
            self::ORANG_TUA => ['scope' => 'tenant', 'unit_scope' => 'own', 'label' => 'Orang Tua'],
            self::PETUGAS_PIKET_MANAGER => ['scope' => 'tenant', 'unit_scope' => 'all', 'label' => 'Petugas Piket Manager'],
            self::PETUGAS_PIKET => ['scope' => 'tenant', 'unit_scope' => 'own', 'label' => 'Petugas Piket'],
            self::SISWA => ['scope' => 'tenant', 'unit_scope' => 'self', 'label' => 'Siswa'],
        ];
    }

    /**
     * Roles that live in the central database.
     *
     * @return array<int, string>
     */
    public static function central(): array
    {
        return self::namesForScope('central');
    }

    /**
     * Roles provisioned for every unit.
     *
     * @return array<int, string>
     */
    public static function tenant(): array
    {
        return self::namesForScope('tenant');
    }

    /**
     * Roles granted every permission out of the box. Every other role starts
     * empty and is configured from the Role & Access screen.
     *
     * @return array<int, string>
     */
    public static function fullAccess(): array
    {
        return [self::SUPER_ADMIN, self::OPERATOR, self::ADMIN_PRINCIPAL, self::UNIT_ADMIN];
    }

    /**
     * Human readable labels keyed by role name.
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return array_map(static fn (array $meta): string => $meta['label'], self::definitions());
    }

    /**
     * @return array<int, string>
     */
    protected static function namesForScope(string $scope): array
    {
        $names = [];

        foreach (self::definitions() as $name => $meta) {
            if ($meta['scope'] === $scope) {
                $names[] = $name;
            }
        }

        return $names;
    }
}
