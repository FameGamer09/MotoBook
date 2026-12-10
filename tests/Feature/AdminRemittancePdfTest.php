<?php

use App\Models\User;

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
test('remittance page offers a PDF export instead of opening the POS', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

    $this->actingAs($admin)
        ->get(route('admin.remittance.index'))
        ->assertSuccessful()
        ->assertSee('Export CSV')
        ->assertSee('Export PDF')
        ->assertDontSee('Open POS');
});

test('remittance PDF export opens a print-ready ledger with selected date filters', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

    $this->actingAs($admin)
        ->get(route('admin.remittance.pdf', [
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-03',
        ]))
        ->assertSuccessful()
        ->assertSee('Rider Daily Income &amp; Collection Ledger')
        ->assertSee('2026-12-01 to 2026-12-03')
        ->assertSee('window.print()', false);
});
