<?php

declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static static OptionOne()
 * @method static static OptionTwo()
 * @method static static OptionThree()
 */
final class Modul extends Enum
{
    const permision = [
        'read',
        'write',
        'edit',
        'delete',
    ];

    const Menu = [
        [
            'text' => 'Dasbor',
            'icon' => 'fa fa-home',
            'permission' => 'dasbor',
            'can' => 'dasbor-read',
            'url' => 'dasbor',
        ],
        [
            'text' => 'Dasbor Demografi',
            'icon' => 'fa fa-home',
            'permission' => 'dasbor-demografi',
            'can' => 'dasbor-demografi-read',
            'url' => 'dasbor-demografi',
        ],
        [
            'text' => 'Profile Kependudukan',
            'icon' => 'fa fa-users',
            'permission' => 'datapokok',
            'submenu' => [
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Penduduk',
                    'url' => 'penduduk',
                    'permission' => 'penduduk',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Kesehatan',
                    'url' => 'data-pokok/kesehatan',
                    'permission' => 'datapokok-kesehatan',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Pendidikan',
                    'url' => 'data-pokok/pendidikan',
                    'permission' => 'datapokok-pendidikan',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Ketenagakerjaan',
                    'url' => 'data-pokok/ketenagakerjaan',
                    'permission' => 'datapokok-ketenagakerjaan',
                ],

                [
                    'text' => 'Penerima Bantuan',
                    'icon' => 'far fa-fw fa-circle',
                    'url' => 'bantuan',
                    'permission' => 'bantuan',
                ],
                [
                    'text' => 'Kelembagaan',
                    'icon' => 'far fa-fw fa-circle',
                    'url' => 'lembaga',
                    'permission' => 'lembaga',
                ],
            ],
        ],
        [
            'text' => 'Statistik Kependudukan',
            'icon' => 'fas fa-chart-pie',
            'permission' => 'statistik',
            'submenu' => [
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Penduduk',
                    'url' => 'statistik/penduduk',
                    'permission' => 'statistik-penduduk',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Keluarga',
                    'url' => 'statistik/keluarga',
                    'permission' => 'statistik-keluarga',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'RTM',
                    'url' => 'statistik/rtm',
                    'permission' => 'statistik-rtm',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Bantuan',
                    'url' => 'statistik/bantuan',
                    'permission' => 'statistik-bantuan',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Laporan Bulanan',
                    'url' => 'statistik/laporan-bulanan',
                    'permission' => 'statistik-laporan-bulanan',
                ],

            ],
        ],
        [
            'text' => 'Laporan',
            'icon' => 'fas fa-file-alt',
            'permission' => 'laporan',
            'submenu' => [
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Desa Aktif',
                    'url' => 'laporan/desa-aktif',
                    'permission' => 'laporan-desa-aktif',
                ],
            ],
        ],
        [
            'text' => 'Data Presisi',
            'icon' => 'fa fa-chart-pie',
            'permission' => 'datapresisi',
            'submenu' => [
                [
                    'text' => 'Statistik',
                    'icon' => 'fa fa-chart-pie',
                    'submenu' => [
                        [
                            'text' => 'Pangan',
                            'url' => 'data-presisi/statistik/pangan',
                            'permission' => 'statistik-datapresisi-pangan',
                        ],
                        [
                            'icon' => 'far fa-fw fa-circle',
                            'text' => 'Sandang',
                            'url' => 'data-presisi/statistik/sandang',
                            'permission' => 'statistik-datapresisi-sandang',
                        ],
                        [
                            'icon' => 'far fa-fw fa-circle',
                            'text' => 'Papan',
                            'url' => 'data-presisi/statistik/papan',
                            'permission' => 'statistik-datapresisi-papan',
                        ],
                        [
                            'icon' => 'far fa-fw fa-circle',
                            'text' => 'Seni Budaya',
                            'url' => 'data-presisi/statistik/senibudaya',
                            'permission' => 'statistik-datapresisi-senibudaya',
                        ],
                        [
                            'icon' => 'far fa-fw fa-circle',
                            'text' => 'Pendidikan',
                            'url' => 'data-presisi/statistik/pendidikan',
                            'permission' => 'statistik-datapresisi-pendidikan',
                        ],
                        [
                            'icon' => 'far fa-fw fa-circle',
                            'text' => 'Kesehatan',
                            'url' => 'data-presisi/statistik/kesehatan',
                            'permission' => 'statistik-datapresisi-kesehatan',
                        ],
                        [
                            'icon' => 'far fa-fw fa-circle',
                            'text' => 'Jaminan Sosial',
                            'url' => 'data-presisi/statistik/jaminan-sosial',
                            'permission' => 'statistik-datapresisi-jaminan-sosial',
                        ],
                        [
                            'icon' => 'far fa-fw fa-circle',
                            'text' => 'Aktivitas Keagamaan',
                            'url' => 'data-presisi/statistik/aktivitas-keagamaan',
                            'permission' => 'statistik-datapresisi-aktivitas-keagamaan',
                        ],
                        [
                            'icon' => 'far fa-fw fa-circle',
                            'text' => 'Ketenagakerjaan',
                            'url' => 'data-presisi/statistik/ketenagakerjaan',
                            'permission' => 'statistik-datapresisi-ketenagakerjaan',
                        ],
                        [
                            'icon' => 'far fa-fw fa-circle',
                            'text' => 'Adat',
                            'url' => 'data-presisi/statistik/adat',
                            'permission' => 'statistik-datapresisi-adat',
                        ],
                    ],
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Pangan',
                    'url' => 'data-presisi/pangan',
                    'permission' => 'datapresisi-pangan',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Sandang',
                    'url' => 'data-pokok/sandang',
                    'permission' => 'datapokok-sandang',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Papan',
                    'url' => 'satu-data/dtks/papan',
                    'permission' => 'datapokok-papan',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Kesehatan',
                    'url' => 'data-presisi/kesehatan',
                    'permission' => 'datapresisi-kesehatan',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Pendidikan',
                    'url' => 'data-presisi/pendidikan',
                    'permission' => 'datapresisi-pendidikan',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Jaminan Sosial',
                    'url' => 'data-pokok/jaminan-sosial',
                    'permission' => 'datapokok-jaminan-sosial',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Ketenagakerjaan',
                    'url' => 'data-presisi/ketenagakerjaan',
                    'permission' => 'datapresisi-ketenagakerjaan',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Adat',
                    'url' => 'data-presisi/adat',
                    'permission' => 'datapresisi-adat',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Agama',
                    'url' => 'data-pokok/agama',
                    'permission' => 'datapokok-agama-adat',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Seni Budaya',
                    'url' => 'data-presisi/seni-budaya',
                    'permission' => 'datapresisi-seni-budaya',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Pariwisata',
                    'url' => 'data-pokok/pariwisata',
                    'permission' => 'datapokok-pariwisata',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Data Infrastruktur',
                    'url' => 'data-pokok/infrastruktur',
                    'permission' => 'datapokok-infrastruktur',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Laporan Pengisian',
                    'url' => 'data-presisi/laporan',
                    'permission' => 'datapresisi-laporan',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Laporan Pengisian Perdesa',
                    'url' => 'data-presisi/laporan/perdesa',
                    'permission' => 'datapresisi-laporan',
                ],
            ],
        ],
        [
            'text' => 'DataSpasial',
            'icon' => 'fas fa-map',
            'permission' => 'dataspasial',
            'submenu' => [
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Skema DataSpasial',
                    'url' => 'dataspasial/skema',
                    'permission' => 'dataspasial-skema',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Peta Gabungan',
                    'url' => 'dataspasial/peta',
                    'permission' => 'dataspasial-peta',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Dasbor DataSpasial',
                    'url' => 'dataspasial/dasbor',
                    'permission' => 'dataspasial-dasbor',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Impor Data',
                    'url' => 'dataspasial/impor',
                    'permission' => 'dataspasial-impor',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Daftar Data Hasil Impor',
                    'url' => 'dataspasial/impor/daftar',
                    'permission' => 'dataspasial-impor',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Monitoring',
                    'url' => 'dataspasial/monitoring',
                    'permission' => 'dataspasial-monitoring',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Log Entri',
                    'url' => 'dataspasial/audit',
                    'permission' => 'dataspasial-audit',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Status Desa',
                    'url' => 'dataspasial/desa',
                    'permission' => 'dataspasial-desa',
                ],
            ],
        ],
        [
            'text' => 'Prodeskel',
            'icon' => 'fa fa-seedling',
            'permission' => 'prodeskel',
            'submenu' => [
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Statistik Komoditas',
                    'url' => 'prodeskel/statistik',
                    'permission' => 'prodeskel-statistik',
                ],
            ],
        ],
        [
            'text' => 'Satu Data',
            'icon' => 'fa fa-database',
            'permission' => 'satu-data',
            'submenu' => [
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Katalog Metadata',
                    'url' => 'katalog-data',
                    'permission' => 'katalog-data',
                ],
            ],
        ],
        [
            'text' => 'SOTK',
            'icon' => 'fa fa-tags',
            'permission' => 'organisasi',
            'submenu' => [
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Departemen',
                    'url' => 'departments',
                    'permission' => 'organisasi-departemen',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Jabatan',
                    'url' => 'positions',
                    'permission' => 'organisasi-position',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Pejabat Daerah',
                    'url' => 'employees',
                    'permission' => 'organisasi-employee',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Struktur Bagan',
                    'url' => 'orgchart',
                    'permission' => 'organisasi-chart',
                ],
            ],
        ],
        [
            'text' => 'Pengaturan OpenSID',
            'icon' => 'fa fa-tags',
            'permission' => 'pengaturan-opensid',
            'submenu' => [
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Program Bantuan',
                    'url' => 'master/bantuan',
                    'permission' => 'master-data-bantuan',
                ],
                [
                    'text' => 'Data Suplemen',
                    'icon' => 'far fa-fw fa-circle',
                    'url' => 'suplemen',
                    'permission' => 'suplemen',
                ],

                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Kategori Artikel',
                    'url' => 'master/kategori/0',
                    'permission' => 'master-data-artikel',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Artikel',
                    'url' => 'master/artikel',
                    'permission' => 'master-data-artikel',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Audit Akses SSO',
                    'url' => 'sso/audit',
                    'permission' => 'sso-audit-read',
                ],
            ],
        ],
        [
            'text' => 'Pengaturan Peta',
            'icon' => 'fa fa-map',
            'permission' => 'pengaturan-peta',
            'submenu' => [
                [
                    'text' => 'Lokasi',
                    'icon' => 'far fa-fw fa-circle',
                    'url' => 'plan',
                    'permission' => 'plan',
                ],
                [
                    'text' => 'Tipe Lokasi',
                    'icon' => 'far fa-fw fa-circle',
                    'url' => 'point',
                    'permission' => 'point',
                ],
            ],
        ],
        [
            'text' => 'Pengaturan Web',
            'icon' => 'fa fa-globe',
            'permission' => 'website',
            'submenu' => [
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Menu Website',
                    'url' => 'cms/menus',
                    'permission' => 'website-menu',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Halaman',
                    'url' => 'cms/pages',
                    'permission' => 'website-pages',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Artikel',
                    'url' => 'cms/articles',
                    'permission' => 'website-article',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Kategori Artikel',
                    'url' => 'cms/categories',
                    'permission' => 'website-categories',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Slider',
                    'url' => 'cms/slides',
                    'permission' => 'website-slider',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Daftar Unduhan',
                    'url' => 'cms/downloads',
                    'permission' => 'website-downloads',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Statistik Pengunjung',
                    'url' => 'cms/statistik',
                    'permission' => 'website-statistik',
                ],
            ],
        ],
        [
            'text' => 'Pengaturan Pengguna',
            'icon' => 'fa fa-globe',
            'permission' => 'website',
            'submenu' => [
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Pengguna',
                    'url' => 'pengaturan/users',
                    'permission' => 'pengaturan-users',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Grup',
                    'url' => 'pengaturan/groups',
                    'permission' => 'pengaturan-group',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Riwayat Pengguna',
                    'url' => 'pengaturan/activities',
                    'permission' => 'pengaturan-activities',
                ],
            ],
        ],
        [
            'text' => 'Pengaturan Aplikasi',
            'icon' => 'fa fa-cog',
            'permission' => 'pengaturan',
            'submenu' => [
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Identitas',
                    'url' => 'pengaturan/identitas',
                    'permission' => 'pengaturan-identitas',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Aplikasi',
                    'url' => 'pengaturan/settings',
                    'permission' => 'pengaturan-settings',
                ],
                [
                    'icon' => 'far fa-fw fa-circle',
                    'text' => 'Image Proxy',
                    'url' => 'pengaturan/image-proxy',
                    'permission' => 'pengaturan-settings',
                ],
                [
                    'text' => 'Aktivasi OTP dan 2FA',
                    'icon' => 'far fa-fw fa-circle',
                    'url' => 'pengaturan/otp',
                ],
            ],
        ],
    ];
}
