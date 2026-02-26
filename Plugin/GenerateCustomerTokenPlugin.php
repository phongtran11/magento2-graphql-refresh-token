<?php

declare(strict_types=1);

namespace Custom\RefreshToken\Plugin;

use Custom\RefreshToken\Api\RefreshTokenRepositoryInterface;
use Magento\CustomerGraphQl\Model\Resolver\GenerateCustomerToken;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use \Magento\Customer\Api\CustomerRepositoryInterface;

/**
 * After plugin on GenerateCustomerToken resolver.
 *
 * When a customer logs in via GraphQL, this plugin generates a refresh token
 * and adds it to the response alongside the access token.
 */
class GenerateCustomerTokenPlugin
{
    private RefreshTokenRepositoryInterface $refreshTokenRepository;
    private $customerRepository;

    public function __construct(
        RefreshTokenRepositoryInterface $refreshTokenRepository,
        CustomerRepositoryInterface $customerRepository
    ) {
        $this->refreshTokenRepository = $refreshTokenRepository;
        $this->customerRepository = $customerRepository;
    }

    /**
     * After resolve — add refresh_token to the result.
     *
     * @param GenerateCustomerToken $subject
     * @param array $result
     * @param Field $field
     * @param mixed $context
     * @param ResolveInfo $info
     * @param array|null $value
     * @param array|null $args
     * @return array
     */
    public function afterResolve(
        GenerateCustomerToken $subject,
        $result,
        Field $field,
        $context,
        ResolveInfo $info,
        array $value = null,
        array $args = null
    ) {
        if (!is_array($result) || empty($result['token'])) {
            return $result;
        }

        if (empty($args['email'])) {
            return $result;
        }

        $accessToken = $result['token'];

        try {
            $customer = $this->customerRepository->get($args['email']);
            $customerId = (int)$customer->getId();

            if ($customerId > 0) {
                $refreshToken = $this->refreshTokenRepository->create($customerId, $accessToken);
                $result['refresh_token'] = $refreshToken;
            }
        } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
            // Customer not found, ignore
        } catch (\Exception $e) {
            // Other errors
        }

        return $result;
    }
}