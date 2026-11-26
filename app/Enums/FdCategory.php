<?php

namespace App\Enums;

enum FdCategory: string
{
    case BankFd = 'bank_fd';
    case CorporateFd = 'corporate_fd';
    case PostOffice = 'post_office';

    public function label(): string
    {
        return match ($this) {
            self::BankFd => 'Bank FD',
            self::CorporateFd => 'Corporate FD',
            self::PostOffice => 'Post Office',
        };
    }
}