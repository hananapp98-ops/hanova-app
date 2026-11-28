<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicLegalPagesTest extends TestCase
{
    public function test_privacy_policy_is_publicly_available(): void
    {
        $this->get('/privacy-policy')
            ->assertOk()
            ->assertSee('سياسة الخصوصية')
            ->assertSee('Hanova Privacy Policy')
            ->assertSee('Beautypharmaa@gmail.com');
    }

    public function test_account_deletion_instructions_are_publicly_available(): void
    {
        $this->get('/account-deletion')
            ->assertOk()
            ->assertSee('طلب حذف حساب Hanova')
            ->assertSee('Hanova Account Deletion Request')
            ->assertSee('Beautypharmaa@gmail.com');
    }
}
