<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuditRequests
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('audit.enabled')) {
            return $next($request);
        }

        $level = DB::transactionLevel();
        DB::beginTransaction();
        try {
            $response = $next($request);
            if ($response->getStatusCode() >= 500) {
                DB::rollBack($level);
                $this->record($request, $response);

                return $response;
            }

            $this->record($request, $response);
            DB::commit();

            return $response;
        } catch (Throwable $exception) {
            DB::rollBack($level);
            throw $exception;
        }
    }

    private function record(Request $request, Response $response): void
    {
        $route = $request->route();
        $models = [];
        foreach ($route?->parameters() ?? [] as $name => $parameter) {
            if ($parameter instanceof Model) {
                $models[$name] = ['type' => $parameter::class, 'id' => (string) $parameter->getKey()];
            }
        }

        AuditLog::query()->create([
            'subject_type' => 'HTTP',
            'subject_id' => $route?->getName() ?? $route?->uri() ?? 'unmatched',
            'event' => 'request',
            'actor_id' => $request->attributes->get('audit.actor_id') ?? $request->user()?->getAuthIdentifier(),
            'new_values' => ['method' => $request->method(), 'status' => $response->getStatusCode(), 'models' => $models],
        ]);
    }
}
