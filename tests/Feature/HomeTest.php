<?php

it('renders the sales landing with the price and the booking action', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee(config('app.name'))
        ->assertSee('uwata-system', false)
        ->assertSee('Agendar reunião')
        ->assertSee('R$ 180', false)
        ->assertSee('R$ 390', false);
});
