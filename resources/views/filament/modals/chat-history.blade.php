<div class="space-y-2" style="max-height:60vh;overflow:auto">
    @forelse($conv->history ?? [] as $m)
        <div style="display:flex;justify-content:{{ $m['role'] === 'user' ? 'flex-start' : 'flex-end' }}">
            <div style="max-width:80%;padding:.5rem .8rem;border-radius:.8rem;white-space:pre-wrap;background:{{ $m['role'] === 'user' ? '#f1f5f9' : '#dbeafe' }};color:#0f172a">{{ $m['text'] }}</div>
        </div>
    @empty
        <p>কোনো মেসেজ নেই।</p>
    @endforelse
    <p style="font-size:.75rem;color:#6b7280">শেষ {{ count($conv->history ?? []) }}টি মেসেজ দেখানো হচ্ছে।</p>
</div>
