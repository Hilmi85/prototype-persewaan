<?php

use App\Models\Bundle;
use App\Models\RecommendationRule;
use App\Models\Role;
use App\Models\User;

test('admin can reactivate a valid inactive recommendation rule', function () {
    $adminRole = Role::query()->create([
        'role_name' => 'admin',
        'description' => 'Administrator',
    ]);
    $admin = User::factory()->create([
        'role_id' => $adminRole->id,
    ]);
    $bundle = Bundle::query()->create([
        'bundle_code' => 'ACTIVATION_TEST',
        'bundle_name' => 'Paket Aktivasi Test',
        'package_category' => 'Lainnya',
        'price' => 100000,
        'is_active' => true,
    ]);
    $rule = RecommendationRule::query()->create([
        'rule_code' => 'ACTIVATION_RULE_TEST',
        'rule_name' => 'Rule Aktivasi Test',
        'bundle_id' => $bundle->id,
        'jenis_acara' => 'Lainnya',
        'budget' => 'Rendah',
        'priority' => 50,
        'is_active' => false,
    ]);

    $this->actingAs($admin)
        ->get(route('recommendation-rules.index'))
        ->assertOk()
        ->assertSee(
            'action="'.route('recommendation-rules.activate', $rule).'"',
            false
        );

    $this->actingAs($admin)
        ->patch(route('recommendation-rules.activate', $rule))
        ->assertRedirect(route('recommendation-rules.index'))
        ->assertSessionHas('success', 'Rule rekomendasi berhasil diaktifkan.');

    expect($rule->fresh()->is_active)->toBeTrue();
});

test('inactive recommendation rule cannot be activated with an inactive bundle', function () {
    $adminRole = Role::query()->create([
        'role_name' => 'admin',
        'description' => 'Administrator',
    ]);
    $admin = User::factory()->create([
        'role_id' => $adminRole->id,
    ]);
    $bundle = Bundle::query()->create([
        'bundle_code' => 'INACTIVE_ACTIVATION_TEST',
        'bundle_name' => 'Paket Nonaktif Test',
        'package_category' => 'Lainnya',
        'price' => 100000,
        'is_active' => false,
    ]);
    $rule = RecommendationRule::query()->create([
        'rule_code' => 'INACTIVE_RULE_TEST',
        'rule_name' => 'Rule Bundle Nonaktif Test',
        'bundle_id' => $bundle->id,
        'jenis_acara' => 'Lainnya',
        'budget' => 'Rendah',
        'priority' => 60,
        'is_active' => false,
    ]);

    $this->actingAs($admin)
        ->patch(route('recommendation-rules.activate', $rule))
        ->assertRedirect(route('recommendation-rules.index'))
        ->assertSessionHas('error');

    expect($rule->fresh()->is_active)->toBeFalse();
});
