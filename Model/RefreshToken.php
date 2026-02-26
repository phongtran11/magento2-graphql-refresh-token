<?php

declare(strict_types=1);

namespace Custom\RefreshToken\Model;

use Magento\Framework\Model\AbstractModel;
use Custom\RefreshToken\Model\ResourceModel\RefreshToken as RefreshTokenResource;

/**
 * Refresh Token data model.
 */
class RefreshToken extends AbstractModel
{
    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(RefreshTokenResource::class);
    }

    /**
     * Get customer ID.
     */
    public function getCustomerId(): int
    {
        return (int)$this->getData('customer_id');
    }

    /**
     * Get token hash.
     */
    public function getToken(): string
    {
        return (string)$this->getData('token');
    }

    /**
     * Get associated access token.
     */
    public function getAccessToken(): string
    {
        return (string)$this->getData('access_token');
    }

    /**
     * Get expiration timestamp.
     */
    public function getExpiresAt(): string
    {
        return (string)$this->getData('expires_at');
    }

    /**
     * Check if the token is revoked.
     */
    public function isRevoked(): bool
    {
        return (bool)$this->getData('revoked');
    }

    /**
     * Check if the token is expired.
     */
    public function isExpired(): bool
    {
        $expiresAt = strtotime($this->getExpiresAt());
        return $expiresAt !== false && $expiresAt < time();
    }
}