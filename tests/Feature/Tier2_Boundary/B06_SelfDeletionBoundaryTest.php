<?php

namespace Tests\Feature\Tier2_Boundary;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesTestUsers;
use Tests\TestCase;

/**
 * Tier 2 Boundary Test: B06 Account Deletion Removal Boundary
 *
 * Verifies that all account deletion endpoints (profile self-delete and admin
 * account/ustadz/wali-murid deletion) are disabled and retain user records.
 */
class B06_SelfDeletionBoundaryTest extends TestCase
{
    use CreatesTestUsers, RefreshDatabase;

    public function test_admin_account_deletion_endpoints_are_removed(): void
    {
        $admin1 = $this->createAdmin(['name' => 'Admin Satu']);
        $admin2 = $this->createAdmin(['name' => 'Admin Dua']);
        $ustadz = $this->createUstadz();
        $wali = $this->createWaliMurid();

        $this->actingAs($admin1)->delete("/admin/akun/{$admin1->id}")->assertNotFound();
        $this->actingAs($admin1)->delete("/admin/akun/{$admin2->id}")->assertNotFound();
        $this->actingAs($admin1)->delete("/admin/ustadz/{$ustadz->id}")->assertStatus(405);
        $this->actingAs($admin1)->delete("/admin/wali-murid/{$wali->id}")->assertStatus(405);

        $this->assertDatabaseHas('users', ['id' => $admin1->id]);
        $this->assertDatabaseHas('users', ['id' => $admin2->id]);
        $this->assertDatabaseHas('users', ['id' => $ustadz->id]);
        $this->assertDatabaseHas('users', ['id' => $wali->id]);
    }

    public function test_users_cannot_delete_own_account_via_profile(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $wali = $this->createWaliMurid();

        $this->actingAs($admin)->delete('/profile', ['password' => 'password123'])->assertStatus(405);
        $this->actingAs($ustadz)->delete('/profile', ['password' => 'password123'])->assertStatus(405);
        $this->actingAs($wali)->delete('/profile', ['password' => 'password123'])->assertStatus(405);

        $this->assertNotNull($admin->fresh());
        $this->assertNotNull($ustadz->fresh());
        $this->assertNotNull($wali->fresh());
    }
}
