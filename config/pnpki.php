<?php

return [
    /*
    | Case-insensitive text that must appear in the certificate issuer for it to be accepted as a PNPKI
    | certificate (DICT's Philippine National PKI). Leave PNPKI_ISSUER_MATCH empty in .env to accept any
    | certificate, e.g. a self-made test certificate while developing.
    */
    'issuer_match' => env('PNPKI_ISSUER_MATCH', 'PNPKI'),

    // Largest .p12 / .pfx file accepted, in kilobytes
    'max_kb' => 512,
];
