<?php

declare(strict_types=1);

namespace Custom\RefreshToken\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Refresh Token resource model.
 */
class RefreshToken extends AbstractDb
{
    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init('custom_refresh_token', 'entity_id');
    }
}