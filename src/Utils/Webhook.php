<?php
namespace PayChangu\Utils;

class Webhook {
    public static function verifySignature($payload, $signature, $secret) {
        $computedSignature = hash_hmac('sha256', $payload, $secret);
        return hash_equals($computedSignature, $signature);
    }
}