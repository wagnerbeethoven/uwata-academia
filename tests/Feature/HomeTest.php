<?php

it('renders the home page with the shared design system', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee(config('app.name'))
        ->assertSee('uwata-system', false)
        ->assertSee('uwata-l-page', false);
});
