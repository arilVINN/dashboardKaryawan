<?php

namespace App\Queries;

use App\Models\Pesan;
use App\Models\User2;
use App\Support\FileStorage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Builds the "one conversation per participant pair" view of the pesan data.
 *
 * - Staff and Kadiv only see conversations they participate in.
 * - HRD can open organisation conversations by message id for monitoring, but
 *   the inbox list only shows conversations they participate in and they can
 *   only reply to those conversations.
 *
 * The class deliberately reads the existing `pesans` table without touching
 * the schema: replies keep pointing at their root (balasan_dari_id_pesan), and
 * a conversation is simply every message exchanged by the same two users.
 */
class ConversationQuery
{
    public const CHANNEL_CODE = 'pt-silindo';

    public const CHANNEL_KEY = 'channel|pt-silindo';

    public const CHANNEL_NAME = 'PT Silindo';

    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    private ?Collection $messages = null;

    /** @var array<string, array<int, Pesan>>|null */
    private ?array $groups = null;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $meta = null;

    private function __construct(private User2 $viewer, private string $mode) {}

    public static function for(User2 $viewer, string $mode): self
    {
        return new self($viewer, $mode === 'hrd' ? 'hrd' : ($mode === 'kadiv' ? 'kadiv' : 'staff'));
    }

    /**
     * Stable key for the two participants of a conversation.
     */
    public static function pairKey(string $firstUserId, string $secondUserId): string
    {
        $ids = [$firstUserId, $secondUserId];
        sort($ids, SORT_STRING);

        return $ids[0].'|'.$ids[1];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function conversations(string $search = '', string $filter = ''): array
    {
        $items = array_values($this->meta());

        if ($this->mode === 'hrd') {
            $items = array_values(array_filter($items, fn (array $item): bool => $item['is_participant']));
        }

        $needle = mb_strtolower(trim($search));
        if ($needle !== '') {
            $items = array_values(array_filter($items, function (array $item) use ($needle): bool {
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $item['name'],
                    $item['subtitle'],
                    $item['preview'],
                    $item['participants'],
                ])));

                return str_contains($haystack, $needle);
            }));
        }

        if (in_array($filter, ['pesan', 'surat'], true)) {
            $items = array_values(array_filter($items, fn (array $item): bool => in_array($filter, $item['types'], true)));
        }

        usort($items, fn (array $a, array $b): int => $b['last_at'] <=> $a['last_at']);

        return $items;
    }

    /**
     * Resolve any message id in a conversation to its pair key.
     *
     * Returns null when the message is missing, has no recipient, or is not
     * visible to the current viewer/mode (ConversationQuery::groups already
     * enforces participant/HRD visibility).
     */
    public function keyForMessage(string $messageId): ?string
    {
        $message = Pesan::query()->whereKey($messageId)->first();

        if (! $message || ! $message->pengirim_id_user || ! $message->penerima_id_user) {
            if ($message && $message->channel_code === self::CHANNEL_CODE) {
                return self::CHANNEL_KEY;
            }

            return null;
        }

        $key = self::pairKey($message->pengirim_id_user, $message->penerima_id_user);

        return isset($this->groups()[$key]) ? $key : null;
    }

    /**
     * Full conversation (metadata + messages) for the given pair key.
     *
     * @return array<string, mixed>|null
     */
    public function conversation(string $key): ?array
    {
        $groups = $this->groups();

        if (! isset($groups[$key])) {
            return null;
        }

        $meta = $this->meta()[$key] ?? null;
        if ($meta === null) {
            return null;
        }

        $messages = collect($groups[$key])
            ->sortBy(fn (Pesan $message): int => $this->timestamp($message))
            ->values();

        $items = [];
        $previousDate = null;

        foreach ($messages as $message) {
            $at = $this->carbon($message);
            $dateKey = $at->toDateString();

            $items[] = [
                'id_pesan' => $message->id_pesan,
                'body' => (string) ($message->deskripsi ?? ''),
                'tipe' => $message->tipe ?? 'pesan',
                'is_mine' => $message->pengirim_id_user === $this->viewer->id_user,
                'sender_name' => $this->personLabel($message->pengirim) ?: 'Pengguna',
                'sender_avatar' => $this->avatar($message->pengirim),
                'sender_initials' => $this->initials($this->personLabel($message->pengirim) ?: 'Pengguna'),
                'time' => $at->format('H:i'),
                'date_key' => $dateKey,
                'date_label' => $dateKey !== $previousDate ? $this->dateLabel($at) : null,
                'attachment' => [
                    'link' => $message->link_lampiran,
                    'file' => $message->file_lampiran ? FileStorage::url($message->file_lampiran) : null,
                ],
            ];

            $previousDate = $dateKey;
        }

        $meta['messages'] = $items;

        return $meta;
    }

    /**
     * Latest direct (non-task) root message between the viewer and another user.
     * Used when starting a new conversation so an existing thread is reused.
     */
    public static function latestDirectRootBetween(User2 $viewer, string $otherUserId): ?Pesan
    {
        return Pesan::query()
            ->whereNull('tugas_id_tugas')
            ->whereNull('balasan_dari_id_pesan')
            ->where('tipe', 'pesan')
            ->where(function ($query) use ($viewer, $otherUserId): void {
                $query->where(function ($inner) use ($viewer, $otherUserId): void {
                    $inner->where('pengirim_id_user', $viewer->id_user)
                        ->where('penerima_id_user', $otherUserId);
                })->orWhere(function ($inner) use ($viewer, $otherUserId): void {
                    $inner->where('pengirim_id_user', $otherUserId)
                        ->where('penerima_id_user', $viewer->id_user);
                });
            })
            ->latest('created_at')
            ->first();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function meta(): array
    {
        if ($this->meta !== null) {
            return $this->meta;
        }

        $this->meta = [];

        foreach ($this->groups() as $key => $messages) {
            $meta = $this->buildMeta($key, collect($messages));

            if ($meta !== null) {
                $this->meta[$key] = $meta;
            }
        }

        return $this->meta;
    }

    /**
     * @param  Collection<int, Pesan>  $messages
     * @return array<string, mixed>|null
     */
    private function buildMeta(string $key, Collection $messages): ?array
    {
        $messages = $messages->sortBy(fn (Pesan $message): int => $this->timestamp($message))->values();

        if ($key === self::CHANNEL_KEY) {
            /** @var Pesan|null $latest */
            $latest = $messages->last();
            $body = $latest ? trim(preg_replace('/\s+/', ' ', (string) ($latest->deskripsi ?? ''))) : '';
            $preview = $latest ? Str::limit($body, 90) : '';
            $lastAt = $latest ? $this->carbon($latest) : now()->timezone(config('app.timezone'));

            if ($preview === '' && $latest && $latest->file_lampiran) {
                $preview = 'Lampiran';
            }

            $root = $messages->first(fn (Pesan $message): bool => $message->channel_code === self::CHANNEL_CODE
                && $message->balasan_dari_id_pesan === null);

            return [
                'key' => $key,
                'is_participant' => true,
                'name' => self::CHANNEL_NAME,
                'subtitle' => 'Grup chat',
                'participants' => 'PT Silindo',
                'avatar' => null,
                'initials' => 'PS',
                'preview' => $preview,
                'preview_is_mine' => $latest ? $latest->pengirim_id_user === $this->viewer->id_user : false,
                'last_at' => $latest ? $lastAt->getTimestamp() : 0,
                'time_label' => $latest ? $this->listTimeLabel($lastAt) : '',
                'types' => ['pesan'],
                'can_reply' => true,
                'reply_root_id' => $root?->id_pesan,
                'reply_recipient_id' => null,
                'anchor_message_id' => $latest?->id_pesan,
                'root_message_id' => $root?->id_pesan,
                'is_channel' => true,
            ];
        }

        /** @var Pesan|null $latest */
        $latest = $messages->last();

        if ($latest === null) {
            return null;
        }

        $viewerId = $this->viewer->id_user;
        $viewerIsParticipant = $latest->pengirim_id_user === $viewerId
            || $latest->penerima_id_user === $viewerId;

        $root = $messages->reverse()->first(fn (Pesan $message): bool => $message->balasan_dari_id_pesan === null);

        if ($viewerIsParticipant) {
            $other = $latest->pengirim_id_user === $viewerId ? $latest->penerima : $latest->pengirim;
            $recipientId = $other?->id_user;
            $eyebrow = null;
            $participants = implode(' · ', array_values(array_filter([
                $this->personLabel($latest->pengirim),
                $this->personLabel($latest->penerima),
            ])));
        } else {
            // HRD oversight: someone else's conversation.
            $other = $latest->pengirim;
            $recipientId = $latest->penerima?->id_user;
            $eyebrow = 'Pemantauan HRD';
            $participants = implode(' → ', array_values(array_filter([
                $this->personLabel($latest->pengirim),
                $this->personLabel($latest->penerima),
            ])));
        }

        $name = $this->personLabel($other) ?: 'Pengguna tidak tersedia';
        $subtitle = $viewerIsParticipant
            ? $this->roleSubtitle($other)
            : trim(($eyebrow ? $eyebrow.' · ' : '').$participants);

        $body = trim(preg_replace('/\s+/', ' ', (string) ($latest->deskripsi ?? '')));
        $preview = Str::limit($body, 90);

        if ($preview === '' && $latest->file_lampiran) {
            $preview = 'Lampiran';
        }

        $lastAt = $this->carbon($latest);
        $canReply = $viewerIsParticipant
            && $root !== null
            && ($root->tipe ?? 'pesan') === 'pesan'
            && $recipientId !== null
            && $recipientId !== $viewerId;

        $types = $messages
            ->map(fn (Pesan $message): string => $message->tipe ?? 'pesan')
            ->unique()
            ->values()
            ->all();

        return [
            'key' => $key,
            'is_participant' => $viewerIsParticipant,
            'name' => $name,
            'subtitle' => $subtitle,
            'participants' => $participants,
            'avatar' => $this->avatar($other),
            'initials' => $this->initials($name),
            'preview' => $preview,
            'preview_is_mine' => $latest->pengirim_id_user === $viewerId,
            'last_at' => $lastAt->getTimestamp(),
            'time_label' => $this->listTimeLabel($lastAt),
            'types' => $types,
            'can_reply' => $canReply,
            'reply_root_id' => $canReply ? $root?->id_pesan : null,
            'reply_recipient_id' => $canReply ? $recipientId : null,
            // Any message id opens the conversation; the latest/root ids are
            // used for canonical URLs and message highlighting.
            'anchor_message_id' => $latest->id_pesan,
            'root_message_id' => $root?->id_pesan,
        ];
    }

    /**
     * @return array<string, array<int, Pesan>>
     */
    private function groups(): array
    {
        if ($this->groups !== null) {
            return $this->groups;
        }

        $this->groups = [];
        $this->groups[self::CHANNEL_KEY] = [];

        foreach ($this->messages() as $message) {
            if ($message->channel_code === self::CHANNEL_CODE) {
                $this->groups[self::CHANNEL_KEY][] = $message;

                continue;
            }

            $sender = $message->pengirim_id_user;
            $recipient = $message->penerima_id_user;

            if (! $sender || ! $recipient) {
                continue;
            }

            $key = self::pairKey($sender, $recipient);
            $this->groups[$key][] = $message;
        }

        return $this->groups;
    }

    /**
     * @return Collection<int, Pesan>
     */
    private function messages(): Collection
    {
        if ($this->messages !== null) {
            return $this->messages;
        }

        $query = Pesan::query()->with([
            'pengirim.karyawan.divisi',
            'pengirim.role',
            'penerima.karyawan.divisi',
            'penerima.role',
        ]);

        if ($this->mode !== 'hrd') {
            $query->where(function ($inner): void {
                $inner->where('channel_code', self::CHANNEL_CODE)
                    ->orWhere('pengirim_id_user', $this->viewer->id_user)
                    ->orWhere('penerima_id_user', $this->viewer->id_user);
            });
        }

        return $this->messages = $query
            ->orderBy('created_at')
            ->orderBy('id_pesan')
            ->get();
    }

    private function timestamp(Pesan $message): int
    {
        return $this->carbon($message)->getTimestamp();
    }

    private function carbon(Pesan $message): Carbon
    {
        $value = $message->created_at ?? $message->tanggal_pesan;

        return ($value ? Carbon::parse($value) : now())->timezone(config('app.timezone'));
    }

    private function listTimeLabel(Carbon $at): string
    {
        $now = now()->timezone(config('app.timezone'));

        if ($at->isSameDay($now)) {
            return $at->format('H:i');
        }

        if ($at->isSameDay($now->copy()->subDay())) {
            return 'Kemarin';
        }

        return $at->day.' '.self::MONTHS[$at->month - 1];
    }

    private function dateLabel(Carbon $at): string
    {
        return $at->day.' '.self::MONTHS[$at->month - 1].' '.$at->year;
    }

    private function personLabel(?User2 $user): string
    {
        if (! $user) {
            return '';
        }

        return (string) ($user->karyawan?->nama ?? $user->username ?? '');
    }

    private function roleSubtitle(?User2 $user): string
    {
        if (! $user) {
            return '';
        }

        $role = $user->role?->nama_role ? ucfirst(strtolower((string) $user->role->nama_role)) : null;
        $division = $user->karyawan?->divisi?->nama_divisi;
        $jabatan = $user->karyawan?->jabatan;

        return implode(' · ', array_values(array_filter([$role ?: $jabatan, $division])));
    }

    private function avatar(?User2 $user): ?string
    {
        $foto = $user?->karyawan?->foto;

        return $foto ? '/storage/'.$foto : null;
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : '?';
    }
}
