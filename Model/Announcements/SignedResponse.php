<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 * GENERATED COPY of src/License/SignedResponse.php (dropshipkit) by build/sync-shared-components.php. Do not edit here: change the original and run the script.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Announcements;

/**
 * The one place that checks a GetDropFlow server's Ed25519 signature (license status, announcements, ...).
 * The signature covers the exact response body bytes. Anything wrong with the inputs counts as "not authentic" (never throws).
 */
class SignedResponse
{
    /**
     * @param string      $body            the response body, byte for byte
     * @param string|null $signatureBase64 the value of the X-Signature header
     * @param string      $publicKeyBase64 the built-in license public key (Base64)
     */
    public static function isAuthentic(string $body, ?string $signatureBase64, string $publicKeyBase64): bool
    {
        if ($signatureBase64 === null) {
            return false;
        }
        $sig = base64_decode($signatureBase64, true);
        $pk = base64_decode($publicKeyBase64, true);

        return $sig !== false
            && $pk !== false
            && strlen($sig) === SODIUM_CRYPTO_SIGN_BYTES
            && strlen($pk) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            && sodium_crypto_sign_verify_detached($sig, $body, $pk);
    }
}
