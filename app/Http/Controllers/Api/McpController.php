<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mcp\ProcurementTools;
use App\Mcp\ToolError;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Model Context Protocol server (streamable HTTP transport, JSON responses).
 *
 * Lets AI assistants such as Claude read procurement data and act on
 * approvals on behalf of the token owner. Authenticate with a personal access
 * token: "Authorization: Bearer <token>".
 */
class McpController extends Controller
{
    private const PROTOCOL_VERSIONS = ['2025-06-18', '2025-03-26', '2024-11-05'];

    public function __construct(private ProcurementTools $tools) {}

    public function handle(Request $request): JsonResponse|Response
    {
        abort_unless($request->user()->is_active, 403, 'This account has been deactivated.');

        $message = json_decode($request->getContent(), true);

        if (!is_array($message)) {
            return $this->error(null, -32700, 'Parse error');
        }
        if (array_is_list($message)) {
            return $this->error(null, -32600, 'Batch requests are not supported');
        }
        if (($message['jsonrpc'] ?? null) !== '2.0' || !is_string($message['method'] ?? null)) {
            return $this->error($message['id'] ?? null, -32600, 'Invalid Request');
        }

        // Notifications and client responses need no reply.
        if (!array_key_exists('id', $message)) {
            return response('', 202);
        }

        $id = $message['id'];
        $params = is_array($message['params'] ?? null) ? $message['params'] : [];

        return match ($message['method']) {
            'initialize' => $this->result($id, $this->initialize($params)),
            'ping' => $this->result($id, (object) []),
            'tools/list' => $this->result($id, ['tools' => $this->tools->definitions()]),
            'tools/call' => $this->callTool($request, $id, $params),
            default => $this->error($id, -32601, "Method not found: {$message['method']}"),
        };
    }

    /** Server-initiated streams are not offered. */
    public function stream(): Response
    {
        return response('', 405, ['Allow' => 'POST']);
    }

    private function initialize(array $params): array
    {
        $requested = $params['protocolVersion'] ?? null;
        $user = request()->user();

        return [
            'protocolVersion' => in_array($requested, self::PROTOCOL_VERSIONS, true) ? $requested : self::PROTOCOL_VERSIONS[0],
            'capabilities' => ['tools' => ['listChanged' => false]],
            'serverInfo' => [
                'name' => str(config('app.name'))->slug() . '-procurement',
                'title' => config('app.name') . ' Procurement',
                'version' => '1.0.0',
            ],
            'instructions' => sprintf(
                'Procurement data for %s, acting as %s. Amounts are in Zambian Kwacha (ZMW). '
                . 'Always confirm with the user before approving or rejecting a purchase request. '
                . 'Invoices "on hold" were stopped by 3-way matching because they bill for more than was ordered or received.',
                $user->organisation->name,
                $user->name,
            ),
        ];
    }

    private function callTool(Request $request, $id, array $params): JsonResponse
    {
        $name = $params['name'] ?? null;
        $args = $params['arguments'] ?? [];

        if (!is_string($name) || !$this->tools->exists($name)) {
            return $this->error($id, -32602, 'Unknown tool: ' . (is_string($name) ? $name : '(none)'));
        }
        if (!is_array($args)) {
            return $this->error($id, -32602, 'Tool arguments must be an object');
        }

        $user = $request->user();
        if ($this->tools->isWrite($name) && !$user->tokenCan('mcp:write')) {
            return $this->result($id, $this->toolText('This access token is read-only. Create a token with approval rights to approve or reject requests.', true));
        }

        try {
            $data = $this->tools->call($name, $args, $user);
        } catch (ToolError $e) {
            return $this->result($id, $this->toolText($e->getMessage(), true));
        } catch (\Throwable $e) {
            Log::error('MCP tool failed', ['tool' => $name, 'error' => $e->getMessage()]);
            return $this->result($id, $this->toolText('The tool failed unexpectedly. Please try again or use the web app.', true));
        }

        return $this->result($id, [
            'content' => [['type' => 'text', 'text' => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]],
            'structuredContent' => (object) $data,
            'isError' => false,
        ]);
    }

    private function toolText(string $text, bool $isError): array
    {
        return ['content' => [['type' => 'text', 'text' => $text]], 'isError' => $isError];
    }

    private function result($id, $result): JsonResponse
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result]);
    }

    private function error($id, int $code, string $message): JsonResponse
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]], $code === -32700 || $code === -32600 ? 400 : 200);
    }
}
