<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Retry;

use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Serialize\SerializerInterface;

class DataCryptor
{
    public function __construct(
        private readonly EncryptorInterface $encryptor,
        private readonly SerializerInterface $serializer
    ) {
    }

    /**
     * Serialize and encrypt an array.
     *
     * @param array<mixed>|null $data
     */
    public function encryptArray(?array $data): ?string
    {
        if ($data === null) {
            return null;
        }

        return $this->encryptor->encrypt(
            $this->serializer->serialize($data)
        );
    }

    /**
     * Decrypt and unserialize an array.
     *
     * @return array<mixed>|null
     */
    public function decryptArray(?string $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        $data = $this->serializer->unserialize(
            $this->encryptor->decrypt($value)
        );

        return is_array($data) ? $data : null;
    }

    /**
     * Encrypt a string.
     */
    public function encryptString(?string $value): ?string
    {
        return $value === null ? null : $this->encryptor->encrypt($value);
    }

    /**
     * Decrypt a string.
     */
    public function decryptString(?string $value): ?string
    {
        return $value === null || $value === ''
            ? null
            : $this->encryptor->decrypt($value);
    }
}
