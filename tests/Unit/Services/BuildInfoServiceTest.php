<?php

namespace Tests\Unit\Services;

use App\Services\BuildInfoService;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Identitas build (#1344): commit dan waktu build dibaca berurutan dari berkas
 * openkab:build-info, folder .git, lalu version.json yang diisi git archive.
 */
class BuildInfoServiceTest extends TestCase
{
    private const SHA_UJI = '0123456789abcdef0123456789abcdef01234567';

    private const SHA_LAIN = 'fedcba9876543210fedcba9876543210fedcba98';

    private const VERSI = 'v2612.0.1';

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.timezone' => 'Asia/Jakarta']);
        $this->dir = storage_path('framework/testing/build-info-'.uniqid());
        File::ensureDirectoryExists($this->dir.'/bootstrap/cache');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    private function tulis(string $relatif, string $isi): void
    {
        File::ensureDirectoryExists(dirname($this->dir.'/'.$relatif));
        File::put($this->dir.'/'.$relatif, $isi);
    }

    private function service(): BuildInfoService
    {
        return new BuildInfoService($this->dir, self::VERSI);
    }

    #[Test]
    public function memakai_openkab_versi_sebagai_versi_default(): void
    {
        $this->assertSame(openkab_versi(), (new BuildInfoService($this->dir))->get()['version']);
    }

    #[Test]
    public function membaca_berkas_build_bila_versinya_sama_dengan_versi_aplikasi(): void
    {
        $this->tulis('bootstrap/cache/build-info.json', json_encode([
            'version' => self::VERSI,
            'commit' => 'ABC1234',
            'built_at' => '2026-12-21T03:00:00+00:00',
        ]));

        $info = $this->service()->get();

        $this->assertSame(BuildInfoService::SUMBER_BUILD, $info['source']);
        $this->assertSame('abc1234', $info['commit']);
        $this->assertSame('abc1234', $info['commit_pendek']);
        $this->assertSame('2026-12-21 10:00', $info['built_at']->format('Y-m-d H:i'));
        $this->assertSame(self::VERSI, $info['version']);
    }

    #[Test]
    public function mengabaikan_berkas_build_dari_versi_lain_lalu_memakai_git(): void
    {
        $this->tulis('bootstrap/cache/build-info.json', json_encode([
            'version' => 'v2611.0.0',
            'commit' => 'abc1234',
            'built_at' => '2026-11-01T00:00:00+00:00',
        ]));
        $this->tulis('.git/HEAD', 'ref: refs/heads/rilis-dev'.PHP_EOL);
        $this->tulis('.git/refs/heads/rilis-dev', self::SHA_UJI.PHP_EOL);

        $info = $this->service()->get();

        $this->assertSame(BuildInfoService::SUMBER_GIT, $info['source']);
        $this->assertSame(self::SHA_UJI, $info['commit']);
        $this->assertSame('0123456', $info['commit_pendek']);
        $this->assertNull($info['built_at']);
    }

    #[Test]
    public function membaca_commit_dari_packed_refs(): void
    {
        $this->tulis('.git/HEAD', 'ref: refs/heads/master');
        $this->tulis('.git/packed-refs', "# pack-refs with: peeled fully-peeled sorted\n".self::SHA_LAIN." refs/heads/lain\n".self::SHA_UJI." refs/heads/master\n");

        $this->assertSame(self::SHA_UJI, $this->service()->gitCommit());
    }

    #[Test]
    public function membaca_commit_dari_head_terlepas(): void
    {
        $this->tulis('.git/HEAD', self::SHA_UJI);

        $this->assertSame(self::SHA_UJI, $this->service()->gitCommit());
    }

    #[Test]
    public function membaca_commit_dari_worktree_yang_git_nya_berupa_berkas_gitdir(): void
    {
        $this->tulis('.git', 'gitdir: repo-utama/.git/worktrees/fitur');
        $this->tulis('repo-utama/.git/worktrees/fitur/HEAD', 'ref: refs/heads/fitur');
        $this->tulis('repo-utama/.git/worktrees/fitur/commondir', '../..');
        $this->tulis('repo-utama/.git/refs/heads/fitur', self::SHA_UJI);

        $this->assertSame(self::SHA_UJI, $this->service()->gitCommit());
    }

    #[Test]
    public function menolak_ref_yang_mencoba_keluar_dari_folder_git(): void
    {
        $this->tulis('.git/HEAD', 'ref: refs/../../rahasia');
        $this->tulis('rahasia', self::SHA_UJI);

        $this->assertNull($this->service()->gitCommit());
    }

    #[Test]
    public function mengabaikan_version_json_yang_placeholdernya_belum_terisi(): void
    {
        $this->tulis('version.json', json_encode(['commit' => '$Format:%h$', 'committed_at' => '$Format:%cI$']));

        $info = $this->service()->get();

        $this->assertNull($info['source']);
        $this->assertNull($info['commit']);
        $this->assertNull($info['built_at']);
    }

    #[Test]
    public function memakai_version_json_dari_arsip_rilis_bila_tidak_ada_git(): void
    {
        $this->tulis('version.json', json_encode(['commit' => 'a675bf9', 'committed_at' => '2026-12-20T09:30:00+07:00']));

        $info = $this->service()->get();

        $this->assertSame(BuildInfoService::SUMBER_ARSIP, $info['source']);
        $this->assertSame('a675bf9', $info['commit']);
        $this->assertSame('2026-12-20 09:30', $info['built_at']->format('Y-m-d H:i'));
    }

    #[Test]
    public function mengembalikan_null_tanpa_error_bila_semua_sumber_tidak_ada_atau_tidak_valid(): void
    {
        $this->tulis('bootstrap/cache/build-info.json', '{bukan json');
        $this->tulis('.git/HEAD', 'bukan-sha');

        $info = $this->service()->get();

        $this->assertNull($info['source']);
        $this->assertNull($info['commit']);
        $this->assertNull($info['commit_pendek']);
        $this->assertNull($info['built_at']);
        $this->assertSame(['admin' => null, 'web' => null], $info['assets']);
    }

    #[Test]
    public function hash_manifest_build_dan_build_web_berubah_ketika_isinya_berubah(): void
    {
        $this->tulis('public/build/manifest.json', '{"a":{"file":"assets/a-1.js"}}');
        $this->tulis('public/build-web/manifest.json', '{"w":{"file":"assets/w-1.js"}}');
        $service = $this->service();
        $sebelum = $service->get()['assets'];

        $this->tulis('public/build/manifest.json', '{"a":{"file":"assets/a-2.js"}}');
        $sesudah = $service->get()['assets'];

        $this->assertSame(8, strlen($sebelum['admin']['hash']));
        $this->assertNotSame($sebelum['admin']['hash'], $sesudah['admin']['hash']);
        $this->assertNotNull($sesudah['admin']['updated_at']);
        $this->assertSame($sebelum['web']['hash'], $sesudah['web']['hash']);
    }

    #[Test]
    #[DataProvider('daftarCommit')]
    public function memvalidasi_format_sha_commit(?string $commit, bool $valid): void
    {
        $this->assertSame($valid, BuildInfoService::isValidCommit($commit));
    }

    public static function daftarCommit(): array
    {
        return [
            'pendek' => ['abc1234', true],
            'penuh' => [self::SHA_UJI, true],
            'terlalu pendek' => ['abc12', false],
            'bukan heksadesimal' => ['xyz1234', false],
            'injeksi' => ['abc1234; rm -rf /', false],
            'null' => [null, false],
        ];
    }
}
