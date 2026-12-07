<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ServiceRequestController extends Controller
{
    /**
     * GET /requests: every user's home after Sign In, My Requests for requesters
     * (S2) and Request Queue for agents (S5). For now the page holds the signed-in
     * header and the heading; M4 adds the list, its filters and pagination.
     */
    public function index(Request $request): View
    {
        return view('service-requests.index', ['user' => $request->user()]);
    }
}
