<?php

use App\Support\PersonaDaLanding;

it('renders the sales landing with the price and the booking action', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee(config('app.name'))
        ->assertSee('uwata-system', false)
        ->assertSee('Agendar reunião')
        ->assertSee('R$ 180', false)
        ->assertSee('R$ 390', false)
        ->assertSee('até 100 alunos por professor')
        ->assertDontSee('ilimitados');
});

it('draws a persona whose photo, name and pronoun agree', function () {
    foreach (PersonaDaLanding::todas() as $slug => $persona) {
        $this->get(route('home', ['persona' => $slug]))
            ->assertOk()
            ->assertSee($persona['nome'])
            ->assertSee($persona['professor'])
            ->assertSee('img/landing/pessoas/'.$slug.'-1264.webp', false)
            ->assertSee('img/landing/pessoas/'.$slug.'-aluno.webp', false)
            ->assertSee('img/landing/pessoas/'.$slug.'-prof.webp', false)
            ->assertSee($persona['ela'] ? 'Ela entra.' : 'Ele entra.')
            ->assertDontSee('em segundos');

        expect(public_path('img/landing/pessoas/'.$slug.'-1264.webp'))->toBeFile()
            ->and(public_path('img/landing/pessoas/'.$slug.'-760.webp'))->toBeFile()
            ->and(public_path('img/landing/pessoas/'.$slug.'-1264.avif'))->toBeFile()
            ->and(public_path('img/landing/pessoas/'.$slug.'-aluno.webp'))->toBeFile()
            ->and(public_path('img/landing/pessoas/'.$slug.'-prof.webp'))->toBeFile();
    }
});

it('never repeats the opening persona in the closing banner', function () {
    foreach (array_keys(PersonaDaLanding::todas()) as $slug) {
        expect(PersonaDaLanding::sortear(null, $slug)['slug'])->not->toBe($slug);
    }
});

it('ignores an unknown persona in the query string', function () {
    $this->get(route('home', ['persona' => '../../etc/passwd']))->assertOk();
});
