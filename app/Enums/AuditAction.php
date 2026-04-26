<?php

declare(strict_types=1);

namespace App\Enums;

enum AuditAction: string
{
    case UserRegistered = 'user.registered';
    case UserLoggedIn = 'user.logged_in';
    case UserLoggedOut = 'user.logged_out';
    case AccountCreated = 'account.created';
    case WithdrawSucceeded = 'withdraw.succeeded';
    case WithdrawFailed = 'withdraw.failed';
    case TransactionDeleted = 'transaction.deleted';
}
