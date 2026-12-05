<?php

return [

    /*
    | Build do Alpine que não avalia texto como JavaScript: a CSP do app (SecurityHeaders) não aceita
    | 'unsafe-eval', e a barra lateral e o menu do usuário do Flux usam Alpine.
    */
    'csp_safe' => true,

];
