<?php

namespace App\Enums;

class TransferStatus
{
    public const DRAFT = 'draft';
    public const COMPLIANCE = 'compliance';
    public const EXECUTION = 'execution';
    public const COMPLETED = 'completed';
    public const REJECTED = 'rejected';
    public const CANCELED = 'canceled';
}
