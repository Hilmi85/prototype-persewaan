<?php

use Database\Seeders\DatabaseSeeder;

test('customer experience section heading is centered consistently', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSeeText('Website Dibuat untuk Pengalaman Pelanggan yang Lebih Mudah')
        ->assertSee('qs-section-heading qs-reveal', false)
        ->assertSee('section-title fw-bold mx-auto mb-3', false);
});

test('catalog photos use top focused framing without changing home photos', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get(route('catalog'))
        ->assertOk()
        ->assertSee('ratio ratio-4x3 bg-cream-soft qs-hover-zoom', false)
        ->assertSee('object-fit-cover qs-catalog-product-photo', false);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('qs-catalog-product-photo', false);
});
