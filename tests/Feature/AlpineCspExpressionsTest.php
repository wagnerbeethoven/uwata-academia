<?php

/**
 * O build CSP do Alpine (livewire.csp.js) não aceita várias instruções em um atributo:
 * `@click="a(); b()"` lança "CSP Parser Error: Unexpected token" só no navegador.
 * Handler composto vira método em resources/js.
 */
function alpineMultiStatementAttributes(string $path): array
{
    $found = [];
    $pattern = '/\s((?:@|x-on:|x-bind:|:)[\w.:-]+|x-show|x-if|x-text|x-init)="([^"]*)"/';

    foreach (file($path) as $number => $line) {
        if (! preg_match_all($pattern, $line, $matches, PREG_SET_ORDER)) {
            continue;
        }
        foreach ($matches as [, $attribute, $expression]) {
            // Entidades HTML (&amp;, &#039;) e Blade ({{ }}) trazem ";" que não é separador de instruções.
            $expression = preg_replace(['/&#?\w+;/', '/\{\{.*?\}\}|\{!!.*?!!\}/'], '', $expression);
            if (preg_match('/;\s*[\w$]/', $expression)) {
                $found[] = $path.':'.($number + 1).' '.$attribute.'="'.$expression.'"';
            }
        }
    }

    return $found;
}

it('keeps multiple statements out of Alpine attributes in every view', function () {
    $files = [];
    $views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'), FilesystemIterator::SKIP_DOTS));
    foreach ($views as $file) {
        if (str_ends_with($file->getPathname(), '.blade.php')) {
            $files[] = $file->getPathname();
        }
    }
    expect($files)->not->toBeEmpty();

    $violations = array_merge([], ...array_map('alpineMultiStatementAttributes', $files));

    expect($violations)->toBe([], "Mova para um método Alpine:\n".implode("\n", $violations));
});

it('detects a multi-statement Alpine attribute', function () {
    $file = tempnam(sys_get_temp_dir(), 'alp');
    file_put_contents($file, '<button @click="addItem(); closeSheet()">+</button>'."\n".'<a @click="open = !open" :class="{ a: b }" x-text="&quot;x;&quot;">');

    expect(alpineMultiStatementAttributes($file))->toHaveCount(1);
    unlink($file);
});
