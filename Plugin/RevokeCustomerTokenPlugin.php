<?php

declare(strict_types=1);

namespace Custom\RefreshToken\Plugin;

use Custom\RefreshToken\Api\RefreshTokenRepositoryInterface;
use Magento\CustomerGraphQl\Model\Resolver\RevokeCustomerToken;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * After plugin on RevokeCustomerToken resolver.
 *
 * When a customer logs out via GraphQL, this plugin revokes all refresh tokens
 * belonging to that customer.
 */
class RevokeCustomerTokenPlugin
{
    private RefreshTokenRepositoryInterface $refreshTokenRepository;

    public function __construct(
        RefreshTokenRepositoryInterface $refreshTokenRepository
        )
    {
        $this->refreshTokenRepository = $refreshTokenRepository;
    }

    /**
     * After resolve — revoke all customer refresh tokens on logout.
     *
     * @param RevokeCustomerToken $subject
     * @param array $result
     * @param Field $field
     * @param mixed $context
     * @param ResolveInfo $info
     * @param array|null $value
     * @param array|null $args
     * @return array
     */
    public function afterResolve(
        RevokeCustomerToken $subject,
        $result,
        Field $field,
        $context,
        ResolveInfo $info,
        array $value = null,
        array $args = null
        )
    {
        /** @var \Magento\GraphQl\Model\Query\ContextInterface $context */
        $customerId = (int)$context->getUserId();

        if ($customerId > 0) {
            $this->refreshTokenRepository->revokeByCustomerId($customerId);
        }

        return $result;
    }
}