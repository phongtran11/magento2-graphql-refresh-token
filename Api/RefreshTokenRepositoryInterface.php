<?php

declare(strict_types=1);

namespace Custom\RefreshToken\Api;

use Custom\RefreshToken\Model\RefreshToken;

/**
 * Repository interface for managing customer refresh tokens.
 */
interface RefreshTokenRepositoryInterface
{
    /**
     * Create a new refresh token for a customer.
     *
     * @param int $customerId
     * @param string $accessToken The associated OAuth access token
     * @return string The plain-text refresh token (to be returned to the client)
     */
    public function create(int $customerId, string $accessToken): string;

    /**
     * Look up a refresh token by its plain-text value.
     *
     * @param string $token Plain-text refresh token
     * @return RefreshToken
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getByToken(string $token): RefreshToken;

    /**
     * Revoke a specific refresh token.
     *
     * @param int $entityId
     * @return void
     */
    public function revoke(int $entityId): void;

    /**
     * Revoke all refresh tokens for a customer.
     *
     * @param int $customerId
     * @return void
     */
    public function revokeByCustomerId(int $customerId): void;

    /**
     * Delete expired and revoked refresh tokens.
     *
     * @return int Number of deleted rows
     */
    public function deleteExpired(): int;
}