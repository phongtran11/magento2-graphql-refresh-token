<?php

declare(strict_types=1);

namespace Custom\RefreshToken\Model\Resolver;

use Custom\RefreshToken\Api\RefreshTokenRepositoryInterface;
use Custom\RefreshToken\Model\RefreshToken;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthenticationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Integration\Api\Data\UserTokenParametersInterfaceFactory as UserTokenParametersFactory;
use Magento\Integration\Api\UserTokenIssuerInterface;
use Magento\Integration\Model\CustomUserContext;

/**
 * Resolver for the refreshCustomerToken GraphQL mutation.
 *
 * Exchanges a valid (non-expired, non-revoked) refresh token for a new
 * access token + rotated refresh token pair.
 */
class RefreshCustomerToken implements ResolverInterface
{
    private RefreshTokenRepositoryInterface $refreshTokenRepository;
    private UserTokenParametersFactory $tokenParametersFactory;
    private UserTokenIssuerInterface $tokenIssuer;

    public function __construct(
        RefreshTokenRepositoryInterface $refreshTokenRepository,
        UserTokenParametersFactory $tokenParametersFactory,
        UserTokenIssuerInterface $tokenIssuer
        )
    {
        $this->refreshTokenRepository = $refreshTokenRepository;
        $this->tokenParametersFactory = $tokenParametersFactory;
        $this->tokenIssuer = $tokenIssuer;
    }

    /**
     * @inheritdoc
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        array $value = null,
        array $args = null
        )
    {
        if (empty($args['refresh_token'])) {
            throw new GraphQlInputException(__('Specify the "refresh_token" value.'));
        }

        $plainRefreshToken = $args['refresh_token'];

        try {
            $refreshToken = $this->refreshTokenRepository->getByToken($plainRefreshToken);
        }
        catch (NoSuchEntityException $e) {
            throw new GraphQlAuthenticationException(__('The refresh token is invalid.'));
        }

        // Validate the refresh token
        if ($refreshToken->isRevoked()) {
            throw new GraphQlAuthenticationException(__('The refresh token has been revoked.'));
        }

        if ($refreshToken->isExpired()) {
            throw new GraphQlAuthenticationException(__('The refresh token has expired. Please log in again.'));
        }

        $customerId = $refreshToken->getCustomerId();

        // Revoke the old refresh token (rotation)
        $this->refreshTokenRepository->revoke((int)$refreshToken->getId());

        // Issue a new access token
        $userContext = new CustomUserContext($customerId, CustomUserContext::USER_TYPE_CUSTOMER);
        $params = $this->tokenParametersFactory->create();
        $newAccessToken = $this->tokenIssuer->create($userContext, $params);

        // Create a new refresh token associated with the new access token
        $newRefreshToken = $this->refreshTokenRepository->create($customerId, $newAccessToken);

        return [
            'token' => $newAccessToken,
            'refresh_token' => $newRefreshToken,
        ];
    }
}