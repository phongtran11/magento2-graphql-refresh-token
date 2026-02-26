<?php

declare(strict_types=1);

namespace Custom\RefreshToken\Cron;

use Custom\RefreshToken\Api\RefreshTokenRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Cron job to clean up expired refresh tokens.
 */
class CleanExpiredRefreshTokens
{
    private RefreshTokenRepositoryInterface $refreshTokenRepository;
    private LoggerInterface $logger;

    public function __construct(
        RefreshTokenRepositoryInterface $refreshTokenRepository,
        LoggerInterface $logger
    ) {
        $this->refreshTokenRepository = $refreshTokenRepository;
        $this->logger = $logger;
    }

    /**
     * Delete expired refresh tokens from the database.
     */
    public function execute(): void
    {
        try {
            $deletedCount = $this->refreshTokenRepository->deleteExpired();
            if ($deletedCount > 0) {
                $this->logger->info(
                    sprintf('Custom_RefreshToken: Cleaned up %d expired refresh token(s).', $deletedCount)
                );
            }
        } catch (\Exception $e) {
            $this->logger->error(
                'Custom_RefreshToken: Error cleaning expired refresh tokens: ' . $e->getMessage()
            );
        }
    }
}
