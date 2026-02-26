<?php

declare(strict_types=1);

namespace Custom\RefreshToken\Model\ResourceModel\RefreshToken;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Custom\RefreshToken\Model\RefreshToken as RefreshTokenModel;
use Custom\RefreshToken\Model\ResourceModel\RefreshToken as RefreshTokenResource;

/**
 * Refresh Token collection.
 */
class Collection extends AbstractCollection
{
    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(RefreshTokenModel::class , RefreshTokenResource::class);
    }
}