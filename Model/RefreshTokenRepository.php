<?php

declare(strict_types=1);

namespace Custom\RefreshToken\Model;

use Custom\RefreshToken\Api\RefreshTokenRepositoryInterface;
use Custom\RefreshToken\Model\RefreshTokenFactory;
use Custom\RefreshToken\Model\ResourceModel\RefreshToken as RefreshTokenResource;
use Custom\RefreshToken\Model\ResourceModel\RefreshToken\CollectionFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Math\Random;
use Magento\Framework\Stdlib\DateTime\DateTime;

/**
 * Repository implementation for managing customer refresh tokens.
 */
class RefreshTokenRepository implements RefreshTokenRepositoryInterface
{
    private const CONFIG_PATH_LIFETIME = 'oauth/refresh_token/lifetime';
    private const TOKEN_LENGTH = 64;

    private RefreshTokenFactory $refreshTokenFactory;
    private RefreshTokenResource $resource;
    private CollectionFactory $collectionFactory;
    private ScopeConfigInterface $scopeConfig;
    private Random $mathRandom;
    private DateTime $dateTime;

    public function __construct(
        RefreshTokenFactory $refreshTokenFactory,
        RefreshTokenResource $resource,
        CollectionFactory $collectionFactory,
        ScopeConfigInterface $scopeConfig,
        Random $mathRandom,
        DateTime $dateTime
        )
    {
        $this->refreshTokenFactory = $refreshTokenFactory;
        $this->resource = $resource;
        $this->collectionFactory = $collectionFactory;
        $this->scopeConfig = $scopeConfig;
        $this->mathRandom = $mathRandom;
        $this->dateTime = $dateTime;
    }

    /**
     * @inheritdoc
     */
    public function create(int $customerId, string $accessToken): string
    {
        $plainToken = $this->mathRandom->getRandomString(self::TOKEN_LENGTH);
        $tokenHash = hash('sha256', $plainToken);

        $lifetimeDays = (int)$this->scopeConfig->getValue(self::CONFIG_PATH_LIFETIME);
        if ($lifetimeDays <= 0) {
            // Default to 30 days if set to 0 or invalid
            $lifetimeDays = 30;
        }
        $expiresAt = $this->dateTime->gmtDate('Y-m-d H:i:s', strtotime("+{$lifetimeDays} days"));

        /** @var RefreshToken $refreshToken */
        $refreshToken = $this->refreshTokenFactory->create();
        $refreshToken->setData([
            'customer_id' => $customerId,
            'token' => $tokenHash,
            'access_token' => $accessToken,
            'expires_at' => $expiresAt,
            'revoked' => 0,
        ]);

        $this->resource->save($refreshToken);

        return $plainToken;
    }

    /**
     * @inheritdoc
     */
    public function getByToken(string $token): RefreshToken
    {
        $tokenHash = hash('sha256', $token);

        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('token', $tokenHash);
        $collection->setPageSize(1);

        /** @var RefreshToken|null $refreshToken */
        $refreshToken = $collection->getFirstItem();

        if (!$refreshToken || !$refreshToken->getId()) {
            throw new NoSuchEntityException(__('Invalid refresh token.'));
        }

        return $refreshToken;
    }

    /**
     * @inheritdoc
     */
    public function revoke(int $entityId): void
    {
        /** @var RefreshToken $refreshToken */
        $refreshToken = $this->refreshTokenFactory->create();
        $this->resource->load($refreshToken, $entityId);

        if ($refreshToken->getId()) {
            $refreshToken->setData('revoked', 1);
            $this->resource->save($refreshToken);
        }
    }

    /**
     * @inheritdoc
     */
    public function revokeByCustomerId(int $customerId): void
    {
        $connection = $this->resource->getConnection();
        $connection->update(
            $this->resource->getMainTable(),
        ['revoked' => 1],
        ['customer_id = ?' => $customerId, 'revoked = ?' => 0]
        );
    }

    /**
     * @inheritdoc
     */
    public function deleteExpired(): int
    {
        $connection = $this->resource->getConnection();
        $now = $this->dateTime->gmtDate('Y-m-d H:i:s');

        return $connection->delete(
            $this->resource->getMainTable(),
        [
            'expires_at < ?' => $now,
        ]
        );
    }
}