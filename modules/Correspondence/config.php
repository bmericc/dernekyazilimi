<?php

return [
    // Certificate revocation lists downloaded ahead of time by signatures:refresh-crls.
    // Any other list met while checking a signature is kept and refreshed too.
    'crl_urls' => [
        'http://depo.kamusm.gov.tr/nes/NESIL.v6.crl',
        'http://depo.kamusm.gov.tr/emuhur/emuhur.v1.crl',
    ],
];
