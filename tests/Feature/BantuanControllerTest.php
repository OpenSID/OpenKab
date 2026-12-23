<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Test;
use Tests\BaseTestCase;

class BantuanControllerTest extends BaseTestCase
{
    use DatabaseTransactions;

    #[Test]
    public function it_can_access_bantuan_index()
    {
        $response = $this->get(route('bantuan'));

        $response->assertStatus(200);
        $response->assertViewIs('bantuan.index');
    }

    #[Test]
    public function it_shows_correct_jumlah_peserta_column_header()
    {
        $response = $this->get(route('bantuan'));

        $response->assertStatus(200);
        $response->assertSee('<th>Jumlah Peserta</th>', false);
        $response->assertDontSee('Jumlah Peseerta');
    }

    #[Test]
    public function it_can_access_bantuan_detail()
    {
        $response = $this->get(route('bantuan.detail', ['id' => 1]));

        $response->assertStatus(200);
        $response->assertViewIs('bantuan.show');
        $response->assertViewHas('id', '1');
    }

    #[Test]
    public function it_can_access_bantuan_cetak()
    {
        $response = $this->get('/bantuan/cetak');

        $response->assertStatus(200);
        $response->assertViewIs('bantuan.cetak');
        $response->assertViewHas('filter');
    }

    #[Test]
    public function it_can_access_bantuan_detail_cetak_peserta()
    {
        $response = $this->get(route('bantuan.detail.cetak', ['id' => 1]));

        $response->assertStatus(200);
        $response->assertViewIs('bantuan.cetak-peserta');
        $response->assertViewHas('id', '1');
        $response->assertViewHas('filter');
    }

    #[Test]
    public function it_passes_filter_params_to_cetak_peserta()
    {
        $response = $this->get(route('bantuan.detail.cetak', ['id' => 1]) . '?search=test');

        $response->assertStatus(200);
        $response->assertViewIs('bantuan.cetak-peserta');
        $response->assertViewHas('filter', function ($filter) {
            return isset($filter['search']) && $filter['search'] === 'test';
        });
    }
}
