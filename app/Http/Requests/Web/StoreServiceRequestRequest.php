<?php

declare(strict_types=1);

namespace App\Http\Requests\Web;

use App\Http\Requests\StoreServiceRequestRequest as SharedStoreServiceRequestRequest;

/**
 * POST /requests (S3). The rules, messages, policy check and line-break
 * handling are the shared ones POST /api/v1/requests uses (04 API Design,
 * Submit a Request). The web adds only the redirect: a rejected submission goes
 * back to New Request with the errors and the input (Post/Redirect/Get).
 */
final class StoreServiceRequestRequest extends SharedStoreServiceRequestRequest
{
    /**
     * @var string
     */
    protected $redirectRoute = 'requests.create';
}
