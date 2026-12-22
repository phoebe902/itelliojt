<?php

namespace App\Support;

use RuntimeException;

/**
 * Reads a PNPKI (or any PKCS#12) certificate bundle so a PDF can be signed with it.
 *
 * The .p12 file and its password are only held in memory for the one request: nothing is saved,
 * and the private key is never written to disk.
 */
class Pnpki
{
    /**
     * @return array{cert: string, pkey: string, extra: string[], name: string, serial: string, issuer: string, valid_from: \Carbon\Carbon, valid_to: \Carbon\Carbon}
     *
     * @throws RuntimeException with a message that is safe to show to the user
     */
    public static function read(string $p12, string $password): array
    {
        if ($p12 === '') {
            throw new RuntimeException('The certificate file is empty.');
        }

        $bag = [];
        if (! @openssl_pkcs12_read($p12, $bag, $password)) {
            // Drain OpenSSL's error queue so it cannot leak into later calls
            while (openssl_error_string() !== false) {
            }

            throw new RuntimeException('Could not open the certificate. Check the password; if it is right, the file may use older encryption and needs to be re-exported from your PNPKI portal.');
        }

        if (empty($bag['cert']) || empty($bag['pkey'])) {
            throw new RuntimeException('That file has no signing certificate and private key.');
        }

        $info = openssl_x509_parse($bag['cert']);
        if (! $info) {
            throw new RuntimeException('The certificate could not be read.');
        }

        $from = \Carbon\Carbon::createFromTimestamp($info['validFrom_time_t']);
        $to   = \Carbon\Carbon::createFromTimestamp($info['validTo_time_t']);

        if (now()->lt($from)) {
            throw new RuntimeException('This certificate is not valid yet (starts ' . $from->format('M j, Y') . ').');
        }
        if (now()->gt($to)) {
            throw new RuntimeException('This certificate expired on ' . $to->format('M j, Y') . '. Renew it with PNPKI first.');
        }

        // If the certificate declares what it may be used for, it has to allow signing
        $usage = $info['extensions']['keyUsage'] ?? null;
        if ($usage && ! preg_match('/Digital Signature|Non Repudiation|Content Commitment/i', $usage)) {
            throw new RuntimeException('This certificate is not meant for digital signing.');
        }

        $issuer = self::dn($info['issuer'] ?? []);

        $match = (string) config('pnpki.issuer_match');
        if ($match !== '' && stripos($issuer, $match) === false) {
            throw new RuntimeException('This does not look like a PNPKI certificate (issuer: ' . ($issuer ?: 'unknown') . ').');
        }

        return [
            'cert'       => $bag['cert'],
            'pkey'       => $bag['pkey'],
            'extra'      => $bag['extracerts'] ?? [],
            'name'       => $info['subject']['CN'] ?? self::dn($info['subject'] ?? []),
            'serial'     => strtoupper($info['serialNumberHex'] ?? (string) ($info['serialNumber'] ?? '')),
            'issuer'     => $issuer,
            'valid_from' => $from,
            'valid_to'   => $to,
        ];
    }

    /** "CN=DICT PNPKI CA, O=DICT" style one-liner from an openssl name array */
    private static function dn(array $name): string
    {
        return collect($name)
            ->map(fn ($v, $k) => $k . '=' . (is_array($v) ? implode('/', $v) : $v))
            ->implode(', ');
    }
}
