<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Validator;

final class SalesmanService
{
    /** @return array<string,string> field => message */
    public static function validate(array $input): array
    {
        $v = Validator::make($input);
        $v->required('name', 'Salesman name')
            ->max('name', 150, 'Salesman name')
            ->companyName('name', 'Salesman name');
        return $v->errors();
    }
}