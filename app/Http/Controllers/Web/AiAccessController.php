<?php

namespace App\Http\Controllers\Web;

use App\Traits\LogsToAudit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Each user manages their own tokens for connecting AI assistants over MCP. */
class AiAccessController extends Controller
{
    use LogsToAudit;

    public function index(): View
    {
        $tokens = Auth::user()->tokens()->latest()->get();
        $endpoint = route('api.mcp');

        return view('ai-access.index', compact('tokens', 'endpoint'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:60'],
            'can_write' => ['nullable', 'boolean'],
        ]);

        $user = Auth::user();
        abort_if($user->tokens()->count() >= 10, 422, 'You already have 10 tokens. Revoke one first.');

        $abilities = ['mcp:read'];
        if (!empty($data['can_write'])) {
            $abilities[] = 'mcp:write';
        }

        $token = $user->createToken($data['name'], $abilities);
        $this->logAudit('created', $token->accessToken, ['name' => $data['name'], 'abilities' => $abilities]);

        return redirect()->route('app.ai-access.index')->with('new_token', $token->plainTextToken);
    }

    public function destroy(string $tokenId): RedirectResponse
    {
        $token = Auth::user()->tokens()->whereKey($tokenId)->firstOrFail();
        $this->logAudit('revoked', $token, ['name' => $token->name]);
        $token->delete();

        return redirect()->route('app.ai-access.index')->with('success', 'Token revoked. Any assistant using it has lost access.');
    }
}
