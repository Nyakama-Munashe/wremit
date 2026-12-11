<?php

namespace Tests\Feature;

use Tests\TestCase;

class TransferFormTest extends TestCase
{
    public function test_hidden_recipient_fields_are_disabled_so_they_do_not_block_transfer_submission(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeHtml('<option value="" selected disabled>Choose a saved recipient</option>')
            ->assertSeeHtml('<input class="detail-input" id="recipient-name" type="text" maxlength="255" placeholder="Full name" autocomplete="name" required disabled>')
            ->assertSeeHtml('<input class="detail-input" id="bank-name" data-required="true" type="text" maxlength="120" placeholder="Bank" disabled>');
    }
}
