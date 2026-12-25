<?php

use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Exceptions\DecryptException;

function encryptRawForCryptoTest(string $plaintext, string $key, string $iv): string
{
    $encrypted = openssl_encrypt(
        $plaintext,
        'AES-256-CBC',
        $key,
        OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING,
        $iv
    );

    if ($encrypted === false) {
        throw new RuntimeException('測試明文長度必須為 16 bytes 的倍數');
    }

    return bin2hex($encrypted);
}

beforeEach(function () {
    $this->hashKey = '12345678901234567890123456789012';
    $this->hashIV = '1234567890123456';

    $this->crypto = (new Crypto)
        ->setHashKey($this->hashKey)
        ->setHashIv($this->hashIV);
});

test('Crypto → 解密支援藍新 1～32 bytes AES 填充', function () {
    $baseLength = strlen(json_encode(['Status' => 'SUCCESS', 'Data' => ''], JSON_THROW_ON_ERROR));

    foreach (range(1, 32) as $padding) {
        $fillerLength = (16 - (($baseLength + $padding) % 16)) % 16;
        $payload = ['Status' => 'SUCCESS', 'Data' => str_repeat('a', $fillerLength)];
        $plaintext = json_encode($payload, JSON_THROW_ON_ERROR).str_repeat(chr($padding), $padding);

        $encrypted = encryptRawForCryptoTest($plaintext, $this->hashKey, $this->hashIV);

        expect($this->crypto->decryptByAES($encrypted))->toBe($payload);
    }
});

test('Crypto → 拒絕無效密文與異常填充', function (Closure $makeEncrypted) {
    $this->crypto->decryptByAES($makeEncrypted($this->hashKey, $this->hashIV));
})->with([
    '空字串' => [fn (): string => ''],
    '非十六進位或奇數長度' => [fn (): string => 'abc'],
    '填充長度為 0' => [fn (string $key, string $iv): string => encryptRawForCryptoTest(
        '{"Status":"OK"}'.chr(0), $key, $iv
    )],
    '填充長度超過 32 bytes' => [fn (string $key, string $iv): string => encryptRawForCryptoTest(
        '{"Status":"OK"}'.str_repeat(chr(33), 33), $key, $iv
    )],
    '填充位元組不一致' => [fn (string $key, string $iv): string => encryptRawForCryptoTest(
        '{"Status":"O"}'.chr(1).chr(2), $key, $iv
    )],
    '解密內容非 JSON 陣列' => [fn (string $key, string $iv): string => encryptRawForCryptoTest(
        '"ok"'.str_repeat(chr(12), 12), $key, $iv
    )],
])->throws(DecryptException::class);
