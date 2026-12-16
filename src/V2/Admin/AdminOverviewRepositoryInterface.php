<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

interface AdminOverviewRepositoryInterface
{
    public function load(): AdminOverview;
}
