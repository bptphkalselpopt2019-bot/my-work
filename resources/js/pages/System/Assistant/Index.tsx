import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Bot,
    ClipboardList,
    Database,
    FileSignature,
    Leaf,
    MessageSquarePlus,
    Send,
    Sparkles,
    Trash2,
    UserCog,
    Users,
} from 'lucide-react';
import { useEffect, useRef } from 'react';
import {
    Button,
    EmptyState,
    PageHeader,
    SectionCard,
    StatCard,
    useConfirm,
} from '@/components/shared';
import { dateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { AiConversation } from '@/types';

import { useI18n } from '@/hooks/use-i18n';
type Props = {
    conversations: AiConversation[];
    activeConversation: AiConversation | null;
    suggestions: string[];
    stats: {
        products: number;
        requests: number;
        bast: number;
        petugas: number;
    };
    aiEnabled: boolean;
};

export default function AssistantIndex({
    conversations,
    activeConversation,
    suggestions,
    stats,
    aiEnabled,
}: Props) {
    const { t } = useI18n();
    const scrollRef = useRef<HTMLDivElement>(null);
    const inputRef = useRef<HTMLTextAreaElement>(null);
    const { confirm, dialog } = useConfirm();

    const { data, setData, post, processing, errors, reset } = useForm<{
        message: string;
        conversation_id: number | null;
    }>({
        message: '',
        conversation_id: activeConversation?.id ?? null,
    });

    useEffect(() => {
        setData('conversation_id', activeConversation?.id ?? null);
    }, [activeConversation?.id]);

    useEffect(() => {
        if (scrollRef.current) {
            scrollRef.current.scrollTop = scrollRef.current.scrollHeight;
        }
    }, [activeConversation?.messages?.length, processing]);

    const send = (message?: string) => {
        const content = (message ?? data.message).trim();

        if (content === '' || processing) {
            return;
        }

        post('/ai-assistant', {
            preserveScroll: true,
            onSuccess: () => {
                reset('message');
                inputRef.current?.focus();
            },
        });
    };

    const removeConversation = async (conversation: AiConversation) => {
        const approved = await confirm({
            title: 'Hapus Percakapan',
            message: `Hapus percakapan "${conversation.title}"? Riwayat percakapan akan hilang permanen.`,
            confirmLabel: 'Hapus',
        });

        if (approved) {
            router.delete(`/ai-assistant/${conversation.id}`, { preserveScroll: true });
        }
    };

    const messages = activeConversation?.messages ?? [];

    return (
        <>
            <Head title="Asisten AI Brigade" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Analitik"
                    title="Asisten AI Brigade"
                    description="Tanyakan kondisi stok, permohonan, pengadaan, dan BAST. Asisten membaca data aktual dari basis data SIM-BPT."
                    actions={
                        <span
                            className={cn(
                                'inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-semibold',
                                aiEnabled
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300'
                                    : 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/60 dark:text-sky-300',
                            )}
                        >
                            {aiEnabled ? (
                                <Sparkles className="size-3.5" />
                            ) : (
                                <Database className="size-3.5" />
                            )}
                            {aiEnabled ? 'Mode AI aktif' : 'Mode basis data lokal'}
                        </span>
                    }
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <StatCard label="Produk Pestisida" value={String(stats.products)} icon={Leaf} />
                    <StatCard
                        label="Permohonan"
                        value={String(stats.requests)}
                        icon={ClipboardList}
                        tone="sky"
                    />
                    <StatCard
                        label="Dokumen BAST"
                        value={String(stats.bast)}
                        icon={FileSignature}
                        tone="amber"
                    />
                    <StatCard
                        label="Petugas POPT"
                        value={String(stats.petugas)}
                        icon={UserCog}
                        tone="emerald"
                    />
                </div>

                <div className="grid gap-4 lg:grid-cols-[280px_1fr]">
                    <SectionCard
                        title="Percakapan"
                        subtitle={`${conversations.length} riwayat`}
                        icon={<Users className="size-4" />}
                        bodyClassName="p-2"
                        actions={
                            <Button
                                asChild
                                variant="ghost"
                                size="icon"
                                className="size-7"
                                title="Percakapan baru"
                            >
                                <Link href="/ai-assistant" aria-label="Percakapan baru">
                                    <MessageSquarePlus className="size-4" />
                                </Link>
                            </Button>
                        }
                    >
                        {conversations.length === 0 ? (
                            <p className="px-2 py-4 text-[11px] text-muted-foreground">
                                Belum ada percakapan. Mulai dengan mengirim pertanyaan.
                            </p>
                        ) : (
                            <div className="flex max-h-72 flex-col gap-1 overflow-y-auto lg:max-h-130">
                                {conversations.map((conversation) => {
                                    const active = conversation.id === activeConversation?.id;

                                    return (
                                        <div
                                            key={conversation.id}
                                            className={cn(
                                                'group flex items-start gap-2 rounded-lg border px-2.5 py-2 transition',
                                                active
                                                    ? 'border-emerald-200 bg-emerald-50 dark:border-emerald-900 dark:bg-emerald-950/40'
                                                    : 'border-transparent hover:bg-muted/60',
                                            )}
                                        >
                                            <Link
                                                href={`/ai-assistant?conversation=${conversation.id}`}
                                                className="min-w-0 flex-1"
                                                preserveScroll
                                            >
                                                <p
                                                    className={cn(
                                                        'truncate text-[11px] font-medium',
                                                        active
                                                            ? 'text-emerald-800 dark:text-emerald-200'
                                                            : 'text-foreground',
                                                    )}
                                                >
                                                    {conversation.title}
                                                </p>
                                                <p className="text-[10px] text-muted-foreground">
                                                    {conversation.messages_count ?? 0} pesan •{' '}
                                                    {dateTime(conversation.updated_at)}
                                                </p>
                                            </Link>
                                            <button
                                                type="button"
                                                onClick={() => removeConversation(conversation)}
                                                className="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded text-muted-foreground opacity-0 transition group-hover:opacity-100 hover:text-rose-600 focus-visible:opacity-100 focus-visible:text-rose-600 focus-visible:ring-2 focus-visible:ring-ring"
                                                aria-label={`Hapus percakapan ${conversation.title}`}
                                                title="Hapus percakapan"
                                            >
                                                <Trash2 className="size-3.5" />
                                            </button>
                                        </div>
                                    );
                                })}
                            </div>
                        )}
                    </SectionCard>

                    <SectionCard
                        title={activeConversation?.title ?? 'Percakapan Baru'}
                        subtitle={
                            aiEnabled
                                ? 'Jawaban dihasilkan AI dengan konteks data SIM-BPT'
                                : 'Jawaban disusun dari analisis basis data lokal'
                        }
                        icon={<Bot className="size-4" />}
                        bodyClassName="p-0"
                    >
                        <div
                            ref={scrollRef}
                            className="flex max-h-115 min-h-80 flex-col gap-3 overflow-y-auto p-4"
                        >
                            {messages.length === 0 ? (
                                <div className="flex flex-1 items-center justify-center py-6">
                                    <EmptyState
                                        icon={Bot}
                                        title="Mulai percakapan"
                                        description="Tanyakan stok, batch kedaluwarsa, permohonan tertunda, pengadaan, atau BAST. Anda juga dapat memilih pertanyaan cepat di bawah."
                                    />
                                </div>
                            ) : (
                                messages.map((message) => {
                                    const isUser = message.role === 'user';

                                    return (
                                        <div
                                            key={message.id}
                                            className={cn(
                                                'flex gap-2.5',
                                                isUser ? 'justify-end' : 'justify-start',
                                            )}
                                        >
                                            {!isUser && (
                                                <div className="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                                                    <Bot className="size-4" />
                                                </div>
                                            )}
                                            <div
                                                className={cn(
                                                    'max-w-[82%] rounded-2xl px-3.5 py-2.5 text-xs leading-relaxed whitespace-pre-line',
                                                    isUser
                                                        ? 'rounded-br-sm bg-emerald-600 text-white'
                                                        : 'rounded-bl-sm border border-border bg-muted/50 text-foreground',
                                                )}
                                            >
                                                {message.content}
                                                <p
                                                    className={cn(
                                                        'mt-1.5 text-[9px]',
                                                        isUser
                                                            ? 'text-emerald-100/80'
                                                            : 'text-muted-foreground',
                                                    )}
                                                >
                                                    {dateTime(message.created_at)}
                                                </p>
                                            </div>
                                        </div>
                                    );
                                })
                            )}

                            {processing && (
                                <div className="flex items-center gap-2.5">
                                    <div className="flex size-7 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                                        <Bot className="size-4" />
                                    </div>
                                    <div className="flex items-center gap-1 rounded-2xl rounded-bl-sm border border-border bg-muted/50 px-3.5 py-3">
                                        <span className="size-1.5 animate-bounce rounded-full bg-emerald-500 [animation-delay:-0.2s]" />
                                        <span className="size-1.5 animate-bounce rounded-full bg-emerald-500 [animation-delay:-0.1s]" />
                                        <span className="size-1.5 animate-bounce rounded-full bg-emerald-500" />
                                    </div>
                                </div>
                            )}
                        </div>

                        <div className="border-t border-border p-3">
                            <form
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    send();
                                }}
                                className="flex items-end gap-2"
                            >
                                <textarea
                                    ref={inputRef}
                                    rows={2}
                                    value={data.message}
                                    onChange={(event) =>
                                        setData('message', event.target.value)
                                    }
                                    onKeyDown={(event) => {
                                        if (event.key === 'Enter' && !event.shiftKey) {
                                            event.preventDefault();
                                            send();
                                        }
                                    }}
                                    aria-label="Pertanyaan untuk asisten"
                                    aria-invalid={!!errors.message}
                                    aria-describedby={
                                        errors.message
                                            ? 'ai-message-error'
                                            : undefined
                                    }
                                    placeholder="Tulis pertanyaan tentang stok, permohonan, pengadaan, atau BAST..."
                                    className="max-h-32 min-h-11 flex-1 resize-none rounded-lg border border-input bg-background px-3 py-2 text-xs outline-none focus-visible:border-emerald-500 focus-visible:ring-2 focus-visible:ring-emerald-500/20"
                                />
                                <Button
                                    type="submit"
                                    size="icon"
                                    className="size-10 shrink-0"
                                    disabled={processing || data.message.trim() === ''}
                                    aria-label="Kirim pertanyaan"
                                    title={t('common.submit')}
                                >
                                    <Send className="size-4" />
                                </Button>
                            </form>
                            {errors.message && (
                                <p
                                    id="ai-message-error"
                                    role="alert"
                                    className="mt-1 text-[11px] text-rose-600"
                                >
                                    {errors.message}
                                </p>
                            )}
                            <p className="mt-1.5 text-[10px] text-muted-foreground">
                                Enter untuk mengirim, Shift+Enter untuk baris baru. Verifikasi
                                keputusan penting dengan data resmi.
                            </p>
                        </div>
                    </SectionCard>
                </div>

                <SectionCard
                    title="Pertanyaan Cepat"
                    subtitle="Pilih untuk mengisi kolom pertanyaan"
                    icon={<Sparkles className="size-4" />}
                >
                    <div className="flex flex-wrap gap-2">
                        {suggestions.map((suggestion) => (
                            <button
                                key={suggestion}
                                type="button"
                                onClick={() => {
                                    setData('message', suggestion);
                                    inputRef.current?.focus();
                                }}
                                className="rounded-full border border-border px-3 py-1.5 text-[11px] font-medium text-muted-foreground transition hover:border-emerald-300 hover:bg-emerald-50/60 hover:text-emerald-700 dark:hover:bg-emerald-950/30 dark:hover:text-emerald-300"
                            >
                                {suggestion}
                            </button>
                        ))}
                    </div>
                </SectionCard>

                <p className="text-[10px] text-muted-foreground">
                    Asisten AI bersifat opsional. Tanpa kunci API, jawaban dihitung langsung dari
                    basis data SIM-BPT sehingga tetap dapat digunakan.
                </p>
            </div>
            {dialog}
        </>
    );
}
