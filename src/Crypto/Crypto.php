<?php

namespace Ycs77\NewebPay\Crypto;

use JsonException;
use Ycs77\NewebPay\Contracts\CheckCodeVerifiable;
use Ycs77\NewebPay\Exceptions\DecryptException;
use Ycs77\NewebPay\Exceptions\EncryptException;
use Ycs77\NewebPay\Exceptions\InvalidCheckCodeException;
use Ycs77\NewebPay\Results\Result;

class Crypto
{
    protected string $hashKey;

    protected string $hashIV;

    /**
     * 使用 AES 加密
     *
     * @throws EncryptException
     */
    public function encryptByAES(array $data): string
    {
        $dataStr = http_build_query($data);

        $value = openssl_encrypt(
            $dataStr,
            'AES-256-CBC',
            $this->hashKey,
            OPENSSL_RAW_DATA,
            $this->hashIV
        );

        if ($value === false) {
            throw new EncryptException('加密錯誤');
        }

        return bin2hex($value);
    }

    /**
     * 使用 AES 加密 JSON 資料
     *
     * @throws EncryptException
     */
    public function encryptJsonByAES(array $data): string
    {
        try {
            $dataStr = json_encode($data, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new EncryptException('加密錯誤', previous: $e);
        }

        $value = openssl_encrypt(
            $dataStr,
            'AES-256-CBC',
            $this->hashKey,
            OPENSSL_RAW_DATA,
            $this->hashIV
        );

        if ($value === false) {
            throw new EncryptException('加密錯誤');
        }

        return bin2hex($value);
    }

    /**
     * 使用 AES 解密
     *
     * @throws DecryptException
     */
    public function decryptByAES(string $encryptedData): array
    {
        if ($encryptedData === '' || strlen($encryptedData) % 2 !== 0 || ! ctype_xdigit($encryptedData)) {
            throw new DecryptException('解密錯誤');
        }

        $binary = hex2bin($encryptedData);

        if ($binary === false) {
            throw new DecryptException('解密錯誤');
        }

        $value = openssl_decrypt(
            $binary,
            'AES-256-CBC',
            $this->hashKey,
            OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING,
            $this->hashIV
        );

        if ($value === false || $value === '') {
            throw new DecryptException('解密錯誤');
        }

        // 藍新回覆的填充可達 32 bytes，超過 OpenSSL 預設的 AES 區塊長度。
        $padding = ord($value[-1]);

        if ($padding < 1 || $padding > 32 || ! str_ends_with($value, str_repeat(chr($padding), $padding))) {
            throw new DecryptException('解密錯誤');
        }

        try {
            $data = json_decode(substr($value, 0, -$padding), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new DecryptException('解密錯誤', previous: $e);
        }

        if (! is_array($data)) {
            throw new DecryptException('解密錯誤');
        }

        return $data;
    }

    /**
     * 使用 SHA256 加密
     */
    public function hashBySHA(string $value): string
    {
        $value = 'HashKey='.$this->hashKey.'&'.$value.'&HashIV='.$this->hashIV;

        return strtoupper(hash('sha256', $value));
    }

    /**
     * 驗證雜湊資料
     *
     * @throws DecryptException
     */
    public function verifyHashData(string $encryptedData, string $hashData): void
    {
        $expectedHash = $this->hashBySHA($encryptedData);

        if (! hash_equals($expectedHash, $hashData)) {
            throw new DecryptException('雜湊驗證錯誤');
        }
    }

    /**
     * 生成檢查碼
     */
    public function encodeCheckValue(array $data): string
    {
        ksort($data);
        $checkStr = http_build_query($data);

        return strtoupper(hash(
            'sha256', 'IV='.$this->hashIV.'&'.$checkStr.'&Key='.$this->hashKey
        ));
    }

    /**
     * 驗證檢查碼
     *
     * @throws InvalidCheckCodeException
     */
    public function verifyCheckCode(Result $result): void
    {
        if ($result instanceof CheckCodeVerifiable) {
            $checkCodeData = [
                'MerchantID' => $result->merchantID(),
                'Amt' => $result->amount(),
                'MerchantOrderNo' => $result->orderNo(),
                'TradeNo' => $result->tradeNo(),
            ];
            ksort($checkCodeData);
            $checkStr = http_build_query($checkCodeData);
            $checkCode = strtoupper(hash(
                'sha256', 'HashIV='.$this->hashIV.'&'.$checkStr.'&HashKey='.$this->hashKey
            ));

            if ($checkCode !== $result->checkCode()) {
                throw new InvalidCheckCodeException($checkCodeData + [
                    'CheckCode' => $result->checkCode(),
                ]);
            }
        }
    }

    public function setHashKey(string $hashKey): self
    {
        $this->hashKey = $hashKey;

        return $this;
    }

    public function setHashIv(string $hashIV): self
    {
        $this->hashIV = $hashIV;

        return $this;
    }
}
