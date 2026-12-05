<x-app-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">AI assistant access</h1>
        <p class="text-sm text-gray-500 mt-1">Connect Claude or another MCP-compatible assistant to {{ config('app.name') }}. It sees only what your role allows, and acts as you.</p>
    </div>

    @if(session('new_token'))
    <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-5" x-data="{ copied: false }">
        <p class="text-sm font-semibold text-amber-900">Copy your token now — it will not be shown again.</p>
        <div class="mt-3 flex gap-2">
            <input id="new-token" readonly value="{{ session('new_token') }}" class="flex-1 font-mono text-xs border border-amber-300 rounded-md px-3 py-2 bg-white">
            <button type="button" @click="navigator.clipboard.writeText(document.getElementById('new-token').value); copied = true" class="px-3 py-2 text-sm font-medium rounded-md bg-amber-600 text-white hover:bg-amber-700" x-text="copied ? 'Copied' : 'Copy'">Copy</button>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm">
                <div class="p-6 border-b border-gray-100">
                    <h2 class="text-base font-semibold text-gray-900">Your tokens</h2>
                </div>
                <table class="w-full text-sm">
                    <thead class="bg-gray-50"><tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Access</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Last used</th>
                        <th class="px-6 py-3"></th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($tokens as $token)
                        <tr>
                            <td class="px-6 py-3 font-medium text-gray-900">{{ $token->name }}<div class="text-xs font-normal text-gray-400">Created {{ $token->created_at->format('d M Y') }}</div></td>
                            <td class="px-6 py-3">
                                @if(in_array('mcp:write', $token->abilities ?? []))
                                    <span class="inline-flex rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700">Read &amp; approve</span>
                                @else
                                    <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">Read only</span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-gray-500">{{ $token->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                            <td class="px-6 py-3 text-right">
                                <form method="POST" action="{{ route('app.ai-access.destroy', $token->id) }}" onsubmit="return confirm('Revoke this token?')">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-red-600 hover:underline">Revoke</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="px-6 py-6 text-center text-gray-500">No tokens yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <form method="POST" action="{{ route('app.ai-access.store') }}" class="p-6 border-t border-gray-100 flex flex-col sm:flex-row gap-3 sm:items-end">
                    @csrf
                    <div class="flex-1">
                        <label class="block text-xs font-medium text-gray-600 mb-1">Token name</label>
                        <input name="name" required maxlength="60" placeholder="e.g. Claude on my laptop" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm">
                    </div>
                    <label class="flex items-center gap-2 text-sm text-gray-700 sm:pb-2">
                        <input type="checkbox" name="can_write" value="1" class="rounded border-gray-300"> Allow approve / reject
                    </label>
                    <button class="px-4 py-2 bg-blue-700 text-white text-sm font-medium rounded-lg hover:bg-blue-800">Create token</button>
                </form>
            </div>

            <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6 space-y-4">
                <h2 class="text-base font-semibold text-gray-900">Connect an assistant</h2>
                <div>
                    <p class="text-xs font-medium text-gray-500 uppercase">MCP endpoint (streamable HTTP)</p>
                    <code class="mt-1 block rounded bg-gray-50 px-3 py-2 font-mono text-xs text-gray-800 break-all">{{ $endpoint }}</code>
                </div>
                <div>
                    <p class="text-xs font-medium text-gray-500 uppercase">Claude Code</p>
                    <code class="mt-1 block rounded bg-gray-900 px-3 py-2 font-mono text-xs text-gray-100 break-all">claude mcp add --transport http {{ str(config('app.name'))->slug() }} {{ $endpoint }} --header "Authorization: Bearer YOUR_TOKEN"</code>
                </div>
                <div>
                    <p class="text-xs font-medium text-gray-500 uppercase">Any MCP client that supports headers</p>
                    <pre class="mt-1 rounded bg-gray-900 px-3 py-2 font-mono text-xs text-gray-100 overflow-x-auto">{
  "mcpServers": {
    "{{ str(config('app.name'))->slug() }}": {
      "type": "http",
      "url": "{{ $endpoint }}",
      "headers": { "Authorization": "Bearer YOUR_TOKEN" }
    }
  }
}</pre>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6">
                <p class="text-sm font-semibold text-gray-900 mb-3">Things you can ask</p>
                <ul class="space-y-2 text-sm text-gray-700">
                    <li>“What's waiting for my approval?”</li>
                    <li>“Why is the tyre invoice on hold, and how much is at stake?”</li>
                    <li>“Has PO-2026-00003 been fully delivered?”</li>
                    <li>“Are we on track for our local-content target this year?”</li>
                    <li>“Which departments have spent the most since July?”</li>
                    <li>“Find citizen-owned suppliers in the Copperbelt.”</li>
                    <li>“Approve PR-2026-00004 — budget confirmed with finance.”</li>
                </ul>
            </div>
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6 text-sm text-gray-600 space-y-2">
                <p class="font-semibold text-gray-900">How access works</p>
                <p>The assistant acts as you: it sees your organisation's data only, within your role's permissions.</p>
                <p>Approvals made through an assistant follow the same workflow and appear in the audit trail.</p>
                <p>Revoke a token at any time to cut off access immediately.</p>
            </div>
        </div>
    </div>
</x-app-layout>
