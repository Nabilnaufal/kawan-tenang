@props([
    'post' => null,
    'time' => 'Baru saja',
    'likes' => 12,
    'replies' => 3,
    'tag' => null,
])

@php
    if (! $post) {
        $post = new \Illuminate\Support\Fluent([
            'id' => uniqid(),
            'body' => trim((string) $slot),
            'tag' => $tag,
            'likes_count' => $likes,
            'comments_count' => $replies,
            'liked' => false,
            'comments' => collect(),
            'created_at' => now(),
        ]);
    }

    $persistent = $post instanceof \App\Models\Post;
    $milikSaya = auth()->check() && $persistent && (int) $post->user_id === (int) auth()->id();
    $alias = $persistent ? ($post->user?->anonymous_name ?? 'Anonim') : 'Anonim';
    $reactions = \App\Models\Post::REACTIONS;
    $reactionCounts = collect($reactions)->map(fn () => 0);
    if ($persistent) {
        $milik = $post->likes->countBy(fn ($user) => $user->pivot->reaction);
        $reactionCounts = collect($reactions)->map(fn ($meta, $key) => (int) $milik->get($key, 0));
    }
    $reactionSaya = $persistent && auth()->check()
        ? $post->likes->firstWhere('id', auth()->id())?->pivot->reaction
        : null;
    $waktu = $post->exists ?? false ? $post->created_at->diffForHumans() : $time;
    $id = 'post-' . $post->id;
@endphp

<article class="rounded-[1.4rem] bg-card p-4 neu-sm sm:p-5" x-data="{ liked: {{ ($post->liked ?? false) ? 'true' : 'false' }}, likes: {{ $post->likes_count }}, showComments: false, report: false, hapus: false, sent: false, reason: 'Ujaran kebencian' }">
    <div class="flex items-start gap-3">
        <span @class([
            'flex size-10 shrink-0 items-center justify-center rounded-full',
            'bg-secondary text-secondary-foreground' => $milikSaya,
            'bg-[#15181b] text-[#faf7ef]' => ! $milikSaya,
        ]) aria-hidden="true"><x-icon name="user" :size="18" /></span>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <span class="text-sm font-semibold">{{ $milikSaya ? 'Saya' : $alias }}</span>
                <span class="text-xs text-muted-foreground">{{ $waktu }}</span>
                @if ($post->tag)<x-status tone="info">{{ $post->tag }}</x-status>@endif
            </div>
            <p class="mt-1 text-xs text-muted-foreground">{{ $milikSaya ? 'Postinganmu · identitas tetap disamarkan' : 'Identitas disamarkan · hanya kamu yang tahu' }}</p>
        </div>
        @if ($persistent && $milikSaya)
            <button type="button" class="flex size-8 items-center justify-center rounded-lg text-muted-foreground hover:bg-muted" aria-label="Opsi postingan" @click="hapus = true"><x-icon name="more" :size="18" /></button>
        @endif
    </div>

    <div class="mt-3 text-sm leading-relaxed text-foreground/90">{{ $post->body }}</div>

    <div class="mt-4 flex items-center gap-1 border-t border-border/60 pt-3 text-xs font-medium text-muted-foreground">
        @auth
        @if ($persistent)
            <div class="relative flex items-center gap-1.5" x-data="reaksiPost({ url: '{{ route('bubble.suka', $post) }}', reaction: @js($reactionSaya), counts: @js($reactionCounts), reactions: @js($reactions) })" @click.outside="open = false">
                <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2 scale-75" x-transition:enter-end="opacity-100 translate-y-0 scale-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0 scale-100" x-transition:leave-end="opacity-0 translate-y-2 scale-75" class="absolute bottom-full left-0 z-20 mb-2 flex origin-bottom-left gap-1 rounded-full bg-card p-1 shadow-lg ring-1 ring-border" aria-label="Pilih reaksi">
                    <template x-for="(meta, key) in reactions" :key="key">
                        <button type="button" class="flex size-9 items-center justify-center rounded-full text-lg transition hover:scale-110 hover:bg-muted" :class="[reaction === key ? 'bg-muted' : '', open ? 'animate-reaction' : '']" :style="'animation-delay: ' + (Object.keys(reactions).indexOf(key) * 45) + 'ms'" :title="meta.label" :aria-label="meta.label" @click="pilih(key)" x-text="meta.emoji"></button>
                    </template>
                </div>
                <button type="button" class="flex items-center gap-1.5 rounded-lg px-2 py-1.5 hover:bg-muted" title="Tahan untuk memilih reaksi" aria-label="Beri reaksi" :aria-pressed="reaction !== null" @pointerdown="mulai" @pointerup="berhenti" @pointerleave="berhenti" @contextmenu.prevent @keydown.enter.prevent="open = !open" @keydown.space.prevent="open = !open" @click="ketuk">
                    <span class="text-base leading-none" x-show="reaction" x-text="reaction ? reactions[reaction].emoji : ''"></span>
                    <x-icon name="heart" :size="16" x-show="! reaction" />
                    <span x-text="total">{{ $reactionCounts->sum() }}</span>
                </button>
                <template x-for="(meta, key) in reactions" :key="'count-'+key">
                    <span x-show="counts[key] > 0" class="flex items-center gap-1 rounded-full bg-muted px-2 py-1 text-[0.7rem]" :title="meta.label">
                        <span x-text="meta.emoji"></span><span x-text="counts[key]"></span>
                    </span>
                </template>
            </div>
        @else
            <span class="flex items-center gap-1.5 px-2 py-1.5"><x-icon name="heart" :size="16" />{{ $post->likes_count }}</span>
        @endif
        @else
            <span class="flex items-center gap-1.5 px-2 py-1.5"><x-icon name="heart" :size="16" />{{ $post->likes_count }}</span>
            @foreach ($reactionCounts as $key => $count)
                @if ($count > 0)
                    <span class="flex items-center gap-1 rounded-full bg-muted px-2 py-1 text-[0.7rem]" title="{{ $reactions[$key]['label'] }}">{{ $reactions[$key]['emoji'] }} {{ $count }}</span>
                @endif
            @endforeach
        @endauth
        <button type="button" class="flex items-center gap-1.5 rounded-lg px-2 py-1.5 hover:bg-muted" :aria-expanded="showComments" @click="showComments = !showComments"><x-icon name="chat" :size="16" />{{ $post->comments_count }}<span class="sr-only">komentar</span></button>
        @auth
        @if (! $milikSaya)
            <button type="button" class="ml-auto flex items-center gap-1.5 rounded-lg px-2 py-1.5 hover:bg-muted" @click="report = true"><x-icon name="flag" :size="15" />Laporkan</button>
        @endif
        @endauth
    </div>

    <div x-show="showComments" x-cloak x-transition.opacity class="mt-3 space-y-3 border-t border-border/60 pt-3">
        @forelse ($post->comments as $comment)
            @php($komentarMilikSaya = auth()->check() && (int) $comment->user_id === (int) auth()->id())
            <div class="flex items-start gap-2.5"><span @class([
                'flex size-7 shrink-0 items-center justify-center rounded-full',
                'bg-secondary text-secondary-foreground' => $komentarMilikSaya,
                'bg-[#15181b] text-[#faf7ef]' => ! $komentarMilikSaya,
            ])><x-icon name="user" :size="14" /></span><div class="rounded-xl bg-muted/70 px-3 py-2"><p class="text-xs font-semibold">{{ $komentarMilikSaya ? 'Saya' : ($comment->user?->anonymous_name ?? 'Anonim') }} <span class="ml-1 font-normal text-muted-foreground">{{ $comment->created_at->diffForHumans() }}</span></p><p class="mt-0.5 text-xs leading-relaxed">{{ $comment->body }}</p></div></div>
        @empty
            <p class="text-xs text-muted-foreground">Belum ada komentar. Jadi kawan pertama yang mendukung.</p>
        @endforelse
        @if ($persistent)
        @auth
            <form class="flex items-center gap-2" method="POST" action="{{ route('bubble.komentar', $post) }}">@csrf<input type="text" name="body" required maxlength="300" placeholder="Tulis dukungan sebagai Saya…" aria-label="Tulis komentar" class="min-w-0 flex-1 rounded-xl bg-input px-3 py-2 text-xs neu-inset focus:outline-none"><button type="submit" class="flex size-9 items-center justify-center rounded-xl bg-primary text-primary-foreground" aria-label="Kirim komentar"><x-icon name="send" :size="15" /></button></form>
        @endauth
        @endif
    </div>

    @if ($persistent && ! $milikSaya)
    @auth
    <div x-show="report" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center bg-foreground/40 p-4 backdrop-blur-sm sm:items-center" role="dialog" aria-modal="true" @keydown.escape.window="report = false">
        <div class="w-full max-w-md rounded-[1.4rem] bg-card p-5 neu" @click.outside="report = false">
            <div class="flex items-start justify-between gap-4"><div><h2 class="text-base font-semibold">Laporkan postingan</h2><p class="mt-1 text-xs text-muted-foreground">Laporanmu dikirim ke moderator.</p></div><button type="button" class="rounded-lg p-1 text-muted-foreground hover:bg-muted" aria-label="Tutup" @click="report = false"><x-icon name="x" :size="18" /></button></div>
            <template x-if="! sent"><form class="mt-4 space-y-3" method="POST" action="{{ route('bubble.lapor', $post) }}" @submit="sent = true">@csrf<label class="block text-xs font-medium text-muted-foreground">Alasan</label><select name="reason" x-model="reason" required class="w-full rounded-xl bg-input px-3 py-2.5 text-sm neu-inset focus:outline-none"><option>Ujaran kebencian</option><option>Pelecehan atau intimidasi</option><option>Membahayakan diri sendiri</option><option>Spam atau penipuan</option></select><label class="block text-xs font-medium text-muted-foreground">Catatan tambahan (opsional)</label><textarea name="note" rows="3" maxlength="500" class="w-full rounded-xl bg-input px-3 py-2.5 text-sm neu-inset focus:outline-none" placeholder="Ceritakan singkat apa yang terjadi…"></textarea><div class="flex justify-end gap-2"><button type="button" class="rounded-xl px-4 py-2 text-sm text-muted-foreground hover:bg-muted" @click="report = false">Batal</button><button type="submit" class="rounded-full bg-destructive px-4 py-2 text-sm font-semibold text-white">Kirim laporan</button></div></form></template>
            <div x-show="sent" x-cloak class="mt-5 flex items-start gap-3 rounded-xl bg-success/10 p-3"><span class="flex size-7 items-center justify-center rounded-full bg-success text-white"><x-icon name="check" :size="15" /></span><p class="text-xs leading-relaxed">Terima kasih. Laporanmu sudah masuk antrean moderasi.</p></div>
        </div>
    </div>
    @endauth
    @endif

    @if ($persistent && $milikSaya)
    @auth
    <div x-show="hapus" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center bg-foreground/40 p-4 backdrop-blur-sm sm:items-center" role="dialog" aria-modal="true" @keydown.escape.window="hapus = false">
        <div class="w-full max-w-md rounded-[1.4rem] bg-card p-5 neu" @click.outside="hapus = false">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold">Hapus postingan?</h2>
                    <p class="mt-1 text-xs leading-relaxed text-muted-foreground">Cerita ini dan komentar di dalamnya akan dihapus dari Forum.</p>
                </div>
                <button type="button" class="rounded-lg p-1 text-muted-foreground hover:bg-muted" aria-label="Tutup" @click="hapus = false"><x-icon name="x" :size="18" /></button>
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" class="rounded-xl px-4 py-2 text-sm text-muted-foreground hover:bg-muted" @click="hapus = false">Batal</button>
                <form method="POST" action="{{ route('bubble.destroy', $post) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-full bg-destructive px-4 py-2 text-sm font-semibold text-white">Hapus postingan</button>
                </form>
            </div>
        </div>
    </div>
    @endauth
    @endif
</article>
