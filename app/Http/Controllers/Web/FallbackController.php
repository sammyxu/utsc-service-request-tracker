<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Router;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Any web URL that no other route answers (S8: an unknown URL gets the same 404
 * page as a missing request). It runs in the web middleware group, so the
 * session has started and the page shows the signed-in header and the link for
 * the viewer's role; without it no route would match, no session would start,
 * and a signed-in user would see the signed-out header and "Go to Sign In".
 *
 * A URL that another route answers by a different method keeps the router's own
 * answers: 405 with Allow, or 200 with Allow for OPTIONS. The /api URLs never
 * reach it (routes/web.php), so the API keeps its JSON 404 and 405.
 */
final class FallbackController extends Controller
{
    public function __invoke(Request $request, Router $router): Response
    {
        $allowed = [];

        foreach ($router->getRoutes()->getRoutes() as $route) {
            if (! $route->isFallback && $route->matches($request, false)) {
                $allowed = [...$allowed, ...$route->methods()];
            }
        }

        // In the router's own order (GET, HEAD, POST, ...), as its Allow header lists them.
        $allowed = array_values(array_intersect(Router::$verbs, $allowed));

        if ($allowed === []) {
            throw new NotFoundHttpException;
        }

        if ($request->isMethod('OPTIONS')) {
            return response('', 200, ['Allow' => implode(',', $allowed)]);
        }

        throw new MethodNotAllowedHttpException($allowed);
    }
}
